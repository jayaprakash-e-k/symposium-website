<?php

namespace App\Filament\Resources\EventRegistrations\Pages;

use App\Exceptions\DomainRuleException;
use App\Filament\Resources\EventRegistrations\EventRegistrationResource;
use App\Filament\Resources\Participants\ParticipantResource;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Participant;
use App\Services\EventRegistrationService;
use App\Support\Csv;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListEventRegistrations extends ListRecords
{
    protected static string $resource = EventRegistrationResource::class;

    protected ?string $subheading = 'Teams and individual entries across your events.';

    protected function getHeaderActions(): array
    {
        return [
            Action::make('onSpot')
                ->label('On-spot registration')
                ->icon(Heroicon::OutlinedPlusCircle)
                ->modalHeading('Register a participant for an event')
                ->modalDescription('Use the participant ID printed on their pass. Add teammates for team events.')
                ->modalSubmitActionLabel('Register')
                ->authorize(fn (): bool => Gate::allows('create', EventRegistration::class))
                ->schema([
                    Select::make('event_id')->label('Event')->required()->searchable()
                        ->options(fn (): array => ParticipantResource::scopeEventOptions(Event::query())->ordered()->pluck('name', 'id')->all()),
                    TextInput::make('leader_code')->label('Participant / leader ID')->required()->maxLength(20),
                    TextInput::make('team_name')->maxLength(120),
                    TagsInput::make('member_codes')->label('Teammate IDs')->placeholder('Add ID and press Enter'),
                ])
                ->action(function (array $data, EventRegistrationService $service): void {
                    $event = Event::query()->findOrFail($data['event_id']);
                    Gate::authorize('create', EventRegistration::class);
                    abort_unless(auth()->user()->canManageEvent($event), 403);

                    $leader = Participant::query()->where('code', strtoupper(trim($data['leader_code'])))->first();

                    if ($leader === null) {
                        Notification::make()->danger()->title('No participant with that ID')->send();

                        return;
                    }

                    try {
                        $service->register($leader, $event, $data['team_name'] ?? null, $data['member_codes'] ?? [], byStaff: true);
                    } catch (DomainRuleException $e) {
                        Notification::make()->danger()->title($e->getMessage())->send();

                        return;
                    }

                    Notification::make()->success()->title('Registered for '.$event->name)->send();
                }),
            Action::make('exportCsv')
                ->label('Export CSV')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('gray')
                ->authorize(fn (): bool => Gate::allows('export', EventRegistration::class))
                ->action(fn (): StreamedResponse => $this->exportCsv()),
        ];
    }

    private function exportCsv(): StreamedResponse
    {
        $rows = $this->getTableQueryForExport()
            ->with(['event', 'members.participant.user'])
            ->lazyById(200)
            ->flatMap(fn (EventRegistration $registration) => $registration->members->map(fn ($member): array => [
                $registration->event->name,
                $registration->getKey(),
                $registration->team_name,
                $member->participant->code,
                $member->participant->user->name,
                $member->participant->user->email,
                $member->participant->user->phone,
                $member->participant->college,
                $member->participant_id === $registration->leader_id,
                $registration->status,
                $member->attendance,
            ]));

        return Csv::download('registrations-'.now()->format('Y-m-d').'.csv', [
            'Event', 'Registration', 'Team', 'ID', 'Name', 'Email', 'Phone', 'College', 'Leader', 'Status', 'Attendance',
        ], $rows);
    }
}
