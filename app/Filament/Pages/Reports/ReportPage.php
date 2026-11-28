<?php

namespace App\Filament\Pages\Reports;

use App\Enums\EventCategory;
use App\Exports\ExportFormat;
use App\Exports\SpreadsheetExportAction;
use App\Filament\Support\DepartmentScope;
use App\Models\Event;
use App\Models\User;
use App\Services\Reports\Report;
use App\Services\Reports\ReportCache;
use App\Services\Reports\ReportExporter;
use App\Services\Reports\ReportScope;
use App\Settings\SymposiumSettings;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;
use UnitEnum;

/**
 * Shared shell for every report: filters, scoped data, stats, charts, tables and exports.
 *
 * @property-read array{data: array{stats: list<array<string, mixed>>, charts: list<array<string, mixed>>, tables: list<array<string, mixed>>}, generated_at: string, cached: bool} $result
 * @property-read array<int, string> $eventOptions
 * @property-read array<int, string> $departmentOptions
 */
abstract class ReportPage extends Page
{
    protected string $view = 'filament.reports.page';

    protected static string|UnitEnum|null $navigationGroup = 'Reports';

    #[Url]
    public ?string $from = null;

    #[Url]
    public ?string $until = null;

    #[Url]
    public ?string $department = null;

    #[Url]
    public ?string $event = null;

    #[Url]
    public ?string $category = null;

    /**
     * The report this page shows.
     *
     * @return class-string<Report>
     */
    abstract protected static function report(): string;

    /**
     * Which filters this report offers.
     *
     * @return list<'dates'|'department'|'event'|'category'>
     */
    public function filters(): array
    {
        return ['dates', 'department', 'event', 'category'];
    }

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->can('reports.view');
    }

    public function getTitle(): string
    {
        return $this->reportInstance()->title();
    }

    public static function getNavigationLabel(): string
    {
        return app(static::report())->title();
    }

    public function getSubheading(): ?string
    {
        return $this->reportInstance()->description();
    }

    public function reportInstance(): Report
    {
        return app(static::report());
    }

    public function scope(): ReportScope
    {
        /** @var User|null $user */
        $user = auth()->user();

        return new ReportScope($user, [
            'from' => $this->from,
            'until' => $this->until,
            'department' => $this->departmentFilterEnabled() ? $this->department : null,
            'event' => $this->event,
            'category' => $this->category,
        ]);
    }

    /**
     * Bypass the cache on the next build (set by the Refresh action).
     */
    protected bool $fresh = false;

    /**
     * The cached build: data plus when it was generated.
     *
     * @return array{data: array{stats: list<array<string, mixed>>, charts: list<array<string, mixed>>, tables: list<array<string, mixed>>}, generated_at: string, cached: bool}
     */
    #[Computed]
    public function result(): array
    {
        $fresh = $this->fresh;
        $this->fresh = false;

        return app(ReportCache::class)->get($this->reportInstance(), $this->scope(), $fresh);
    }

    /**
     * @return array{stats: list<array<string, mixed>>, charts: list<array<string, mixed>>, tables: list<array<string, mixed>>}
     */
    public function data(): array
    {
        return $this->result['data'];
    }

    public function generatedAt(): Carbon
    {
        return Carbon::parse($this->result['generated_at']);
    }

    public function refreshReport(): void
    {
        $this->fresh = true;
        unset($this->result);
    }

    /**
     * @return array<int, string>
     */
    #[Computed]
    public function eventOptions(): array
    {
        /** @var User|null $user */
        $user = auth()->user();

        return (new ReportScope($user, ['department' => $this->departmentFilterEnabled() ? $this->department : null, 'category' => $this->category]))
            ->events()->ordered()->get(['events.id', 'events.name'])->mapWithKeys(fn (Event $event): array => [$event->id => $event->name])->all();
    }

    /**
     * @return array<int, string>
     */
    #[Computed]
    public function departmentOptions(): array
    {
        return $this->departmentFilterEnabled() ? DepartmentScope::options() : [];
    }

    /**
     * @return array<string, string>
     */
    public function categoryOptions(): array
    {
        return collect(EventCategory::cases())->mapWithKeys(fn (EventCategory $c) => [$c->value => $c->getLabel()])->all();
    }

    public function departmentFilterEnabled(): bool
    {
        try {
            return in_array('department', $this->filters(), true) && app(SymposiumSettings::class)->multi_department;
        } catch (Throwable) {
            return false;
        }
    }

    public function hasActiveFilters(): bool
    {
        return filled($this->from) || filled($this->until) || filled($this->department) || filled($this->event) || filled($this->category);
    }

    public function resetFilters(): void
    {
        $this->reset(['from', 'until', 'department', 'event', 'category']);
    }

    public function updated(string $property): void
    {
        // Changing department or category can invalidate the chosen event.
        if (in_array($property, ['department', 'category'], true) && filled($this->event) && ! array_key_exists((int) $this->event, $this->eventOptions)) {
            $this->event = null;
        }
    }

    /**
     * @return array<int, Action|ActionGroup>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('refresh')
                ->label(__('Refresh'))
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('gray')
                ->action(function (): void {
                    $this->refreshReport();

                    Notification::make()->success()->title(__('Report refreshed'))->send();
                }),
            ActionGroup::make([
                SpreadsheetExportAction::make()
                    ->modalDescription(__('XLSX has a Summary sheet and one sheet per table; CSV puts every table in one file.'))
                    ->action(fn (array $data): BinaryFileResponse => app(ReportExporter::class)->spreadsheet($this->reportInstance(), $this->scope(), $this->data(), ExportFormat::fromData($data))),
                Action::make('exportPdf')
                    ->label(__('Export PDF'))
                    ->icon(Heroicon::OutlinedDocumentArrowDown)
                    ->action(fn (): StreamedResponse => app(ReportExporter::class)->pdf($this->reportInstance(), $this->scope(), $this->data())),
            ])
                ->label(__('Export'))
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->button()
                ->color('gray')
                ->visible(fn (): bool => (bool) auth()->user()?->can('reports.export')),
        ];
    }
}
