<?php

namespace App\Filament\Resources\Coordinators\Pages;

use App\Actions\InviteCoordinator;
use App\Filament\Resources\Coordinators\CoordinatorResource;
use App\Models\Event;
use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;

class CreateCoordinator extends CreateRecord
{
    protected static string $resource = CoordinatorResource::class;

    protected static ?string $title = 'Invite coordinator';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Account')
                ->description('We e-mail a secure link to set their password. No password is ever sent.')
                ->icon(Heroicon::OutlinedUserCircle)
                ->columns(2)->columnSpanFull()->schema([
                    TextInput::make('name')->required()->maxLength(120),
                    TextInput::make('email')->email()->required()->maxLength(150)->unique(User::class, 'email'),
                    TextInput::make('phone')->tel()->regex('/^[6-9][0-9]{9}$/'),
                ]),
            Section::make('Coordination')
                ->description('Choose a role and the events they will manage.')
                ->icon(Heroicon::OutlinedCalendarDays)
                ->columns(2)->columnSpanFull()->schema([
                    ...CoordinatorResource::coordinatorFields(),
                    CoordinatorResource::roleField(),
                    Select::make('events')->options(fn (): array => Event::query()->ordered()->pluck('name', 'id')->all())
                        ->multiple()->columnSpanFull(),
                ]),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return app(InviteCoordinator::class)->handle(InviteCoordinator::input($data));
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Coordinator invited – a set-password e-mail has been sent.';
    }
}
