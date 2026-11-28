<?php

namespace App\Filament\Resources\PaperSubmissions;

use App\Enums\PaperStatus;
use App\Filament\Concerns\ScopesToManagedEvents;
use App\Filament\Resources\PaperSubmissions\Pages\ListPaperSubmissions;
use App\Filament\Resources\PaperSubmissions\Pages\ViewPaperSubmission;
use App\Filament\Resources\Participants\ParticipantResource;
use App\Filament\Support\DepartmentScope;
use App\Mail\PaperResultMail;
use App\Models\PaperSubmission;
use App\Services\PdfService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;
use UnitEnum;

class PaperSubmissionResource extends Resource
{
    use ScopesToManagedEvents;

    protected static ?string $model = PaperSubmission::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|UnitEnum|null $navigationGroup = 'Symposium';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Paper submissions';

    protected static ?string $recordTitleAttribute = 'title';

    public static function getNavigationBadge(): ?string
    {
        $pending = static::getEloquentQuery()->where('status', PaperStatus::Pending)->count();

        return $pending > 0 ? (string) $pending : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Awaiting review';
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getEloquentQuery(): Builder
    {
        return static::scopeToManagedEvents(parent::getEloquentQuery())
            ->with(['event', 'registration.leader.user', 'registration.members.participant.user', 'reviewer']);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Submission')->columns(2)->columnSpanFull()->schema([
                TextEntry::make('title')->columnSpanFull(),
                TextEntry::make('event.name')->label('Event'),
                TextEntry::make('status')->badge(),
                TextEntry::make('registration.team_name')->label('Team')->placeholder('—'),
                TextEntry::make('team')->label('Members')
                    ->state(fn (PaperSubmission $record): string => $record->registration->members
                        ->map(fn ($m) => $m->participant->user->name.' ('.$m->participant->code.', '.$m->participant->college.')')
                        ->implode("\n")),
                TextEntry::make('abstract')->columnSpanFull()->prose(),
                TextEntry::make('original_name')->label('File')->placeholder('No file uploaded'),
                TextEntry::make('reviewer.name')->label('Reviewed by')->placeholder('—'),
                TextEntry::make('created_at')->label('Submitted')->dateTime('d M Y, h:i A'),
                TextEntry::make('reviewed_at')->dateTime('d M Y, h:i A')->placeholder('—'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('title')->searchable()->wrap()->limit(80),
                TextColumn::make('event.name')->label('Event')->sortable(),
                TextColumn::make('registration.leader.code')->label('Leader ID')->searchable(),
                TextColumn::make('registration.leader.user.name')->label('Leader')->searchable(),
                TextColumn::make('status')->badge(),
                TextColumn::make('created_at')->label('Submitted')->dateTime('d M Y')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(PaperStatus::class),
                SelectFilter::make('event_id')->label('Event')
                    ->relationship('event', 'name', fn (Builder $query) => ParticipantResource::scopeEventOptions($query->where('accepts_papers', true))),
                DepartmentScope::filter('event'),
            ])
            ->recordActions([
                ActionGroup::make([
                    ViewAction::make(),
                    static::downloadAction(),
                    static::selectionLetterAction(),
                    static::reviewAction(PaperStatus::Selected),
                    static::reviewAction(PaperStatus::Rejected),
                ]),
            ])
            ->emptyStateIcon(Heroicon::OutlinedDocumentText)
            ->emptyStateHeading('No papers submitted yet')
            ->emptyStateDescription('Teams registered for events that accept papers can upload them from their dashboard.')
            ->toolbarActions([
                BulkActionGroup::make([
                    static::bulkReviewAction(PaperStatus::Selected),
                    static::bulkReviewAction(PaperStatus::Rejected),
                ]),
            ]);
    }

    public static function downloadAction(): Action
    {
        return Action::make('download')
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->color('gray')
            ->visible(fn (PaperSubmission $record): bool => filled($record->file_path) && Gate::allows('download', $record))
            ->action(function (PaperSubmission $record): ?StreamedResponse {
                Gate::authorize('download', $record);

                $disk = Storage::disk('local');
                $path = $record->file_path;

                if ($path === null || ! $disk->exists($path)) {
                    Notification::make()->danger()->title('File not found')->send();

                    return null;
                }

                $extension = pathinfo((string) $record->original_name, PATHINFO_EXTENSION) ?: pathinfo($path, PATHINFO_EXTENSION);
                $name = Str::slug($record->registration->leader->code.'-'.$record->title).($extension ? '.'.$extension : '');

                return $disk->download($path, $name);
            });
    }

    public static function selectionLetterAction(): Action
    {
        return Action::make('selectionLetter')
            ->label('Selection letter')
            ->icon(Heroicon::OutlinedDocumentCheck)
            ->color('gray')
            ->visible(fn (PaperSubmission $record): bool => Gate::allows('selectionLetter', $record))
            ->action(function (PaperSubmission $record, PdfService $pdf): StreamedResponse {
                Gate::authorize('selectionLetter', $record);

                return response()->streamDownload(fn () => print ($pdf->paperSelectionLetter($record)->output()), PdfService::selectionLetterFilename($record), ['Content-Type' => 'application/pdf']);
            });
    }

    public static function reviewAction(PaperStatus $status): Action
    {
        $selected = $status === PaperStatus::Selected;

        return Action::make($selected ? 'select' : 'reject')
            ->label($selected ? 'Select' : 'Reject')
            ->icon($selected ? Heroicon::OutlinedCheckCircle : Heroicon::OutlinedXCircle)
            ->color($selected ? 'success' : 'danger')
            ->visible(fn (PaperSubmission $record): bool => $record->status !== $status && Gate::allows('review', $record))
            ->schema([Toggle::make('notify')->label('E-mail the team')->default(true)])
            ->modalHeading(fn (PaperSubmission $record): string => ($selected ? 'Select' : 'Reject').' “'.$record->title.'”?')
            ->modalDescription($selected ? 'The team is told their paper was selected and receives a selection letter.' : 'The team is told their paper was not selected this time.')
            ->modalSubmitActionLabel($selected ? 'Select paper' : 'Reject paper')
            ->action(function (PaperSubmission $record, array $data) use ($status): void {
                Gate::authorize('review', $record);
                static::applyReview($record, $status, (bool) ($data['notify'] ?? false));
                Notification::make()->success()->title('Marked as '.$status->getLabel())->send();
            });
    }

    public static function bulkReviewAction(PaperStatus $status): BulkAction
    {
        $selected = $status === PaperStatus::Selected;

        return BulkAction::make($selected ? 'bulkSelect' : 'bulkReject')
            ->label($selected ? 'Select papers' : 'Reject papers')
            ->icon($selected ? Heroicon::OutlinedCheckCircle : Heroicon::OutlinedXCircle)
            ->color($selected ? 'success' : 'danger')
            ->schema([Toggle::make('notify')->label('E-mail the teams')->default(true)])
            ->action(function (Collection $records, array $data) use ($status): void {
                $count = 0;

                foreach ($records as $record) {
                    if ($record instanceof PaperSubmission && Gate::allows('review', $record)) {
                        static::applyReview($record, $status, (bool) ($data['notify'] ?? false));
                        $count++;
                    }
                }

                Notification::make()->success()->title("{$count} paper(s) marked as {$status->getLabel()}")->send();
            })
            ->deselectRecordsAfterCompletion();
    }

    public static function applyReview(PaperSubmission $paper, PaperStatus $status, bool $notify): void
    {
        $paper->forceFill([
            'status' => $status,
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
        ])->save();

        if (! $notify) {
            return;
        }

        $paper->loadMissing('registration.members.participant.user');

        foreach ($paper->registration->members as $member) {
            try {
                Mail::to($member->participant->user)->send(new PaperResultMail($paper, $member->participant));
            } catch (Throwable $e) {
                report($e);
            }
        }
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPaperSubmissions::route('/'),
            'view' => ViewPaperSubmission::route('/{record}'),
        ];
    }
}
