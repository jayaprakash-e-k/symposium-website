<?php

namespace App\Filament\Widgets;

use App\Models\Event;
use App\Models\User;
use Filament\Widgets\ChartWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class RegistrationsPerEventChart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected ?string $heading = 'Participants per event';

    protected ?string $description = 'Individuals and teams registered for each event.';

    protected int|string|array $columnSpan = ['default' => 1, 'lg' => 2];

    protected ?string $maxHeight = '300px';

    public static function canView(): bool
    {
        return (bool) auth()->user()?->can('dashboard.view');
    }

    protected function getType(): string
    {
        return 'bar';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getOptions(): array
    {
        return [
            'plugins' => ['legend' => ['position' => 'bottom', 'labels' => ['boxWidth' => 10, 'usePointStyle' => true]]],
            'scales' => [
                'x' => ['grid' => ['display' => false]],
                'y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0], 'grid' => ['color' => 'rgba(113,113,122,0.15)']],
            ],
            'datasets' => ['bar' => ['borderRadius' => 6, 'maxBarThickness' => 28]],
        ];
    }

    protected function getData(): array
    {
        /** @var User $user */
        $user = auth()->user();
        $ids = $user->managedEventIds();

        $events = Event::query()
            ->when($ids, fn (Builder $q, Collection $ids) => $q->whereKey($ids->all()))
            ->withCount(['members', 'registrations'])
            ->ordered()
            ->get();

        return [
            'datasets' => [
                ['label' => 'Participants', 'data' => $events->pluck('members_count')->all()],
                ['label' => 'Teams / entries', 'data' => $events->pluck('registrations_count')->all(), 'backgroundColor' => 'rgba(113,113,122,0.35)', 'borderColor' => 'rgba(113,113,122,0.6)'],
            ],
            'labels' => $events->pluck('name')->all(),
        ];
    }
}
