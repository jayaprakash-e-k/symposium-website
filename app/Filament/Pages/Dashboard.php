<?php

namespace App\Filament\Pages;

use App\Filament\Resources\EventRegistrations\EventRegistrationResource;
use App\Filament\Resources\Events\EventResource;
use App\Filament\Resources\Participants\ParticipantResource;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Participant;
use App\Settings\SymposiumSettings;
use App\Support\CurrentUser;
use Filament\Actions\Action;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use Throwable;

class Dashboard extends BaseDashboard
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;

    protected static ?string $navigationLabel = 'Overview';

    public function getTitle(): string
    {
        return 'Overview';
    }

    public function getHeading(): string
    {
        $hour = (int) now()->format('G');
        $greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');

        return $greeting.', '.str(CurrentUser::get()->name)->before(' ');
    }

    public function getSubheading(): ?string
    {
        $user = CurrentUser::get();
        $scope = $user->canManageAllEvents() ? 'all events' : 'your assigned events';

        try {
            $symposium = app(SymposiumSettings::class);
            $countdown = $symposium->starts_at?->isFuture()
                ? ' · '.$symposium->name.' starts '.$symposium->starts_at->diffForHumans()
                : '';
        } catch (Throwable) {
            $countdown = '';
        }

        return 'Here is what is happening across '.$scope.$countdown.'.';
    }

    /**
     * @return int|array<string, int>
     */
    public function getColumns(): int|array
    {
        return ['default' => 1, 'lg' => 3];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('onSpot')
                ->label('On-spot registration')
                ->icon(Heroicon::OutlinedUserPlus)
                ->url(fn (): string => ParticipantResource::getUrl('index'))
                ->visible(fn (): bool => Gate::allows('create', Participant::class)),
            Action::make('registrations')
                ->label('Registrations')
                ->icon(Heroicon::OutlinedTicket)
                ->color('gray')
                ->url(fn (): string => EventRegistrationResource::getUrl('index'))
                ->visible(fn (): bool => Gate::allows('viewAny', EventRegistration::class)),
            Action::make('newEvent')
                ->label('New event')
                ->icon(Heroicon::OutlinedPlus)
                ->color('gray')
                ->url(fn (): string => EventResource::getUrl('create'))
                ->visible(fn (): bool => Gate::allows('create', Event::class)),
        ];
    }
}
