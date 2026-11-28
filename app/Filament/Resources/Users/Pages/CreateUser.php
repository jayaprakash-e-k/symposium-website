<?php

namespace App\Filament\Resources\Users\Pages;

use App\Exceptions\DomainRuleException;
use App\Filament\Resources\Users\UserResource;
use App\Filament\Support\StaffRoles;
use App\Models\User;
use App\Support\CurrentUser;
use App\Support\FormData;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Exceptions\Halt;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/**
 * @method User getRecord()
 */
class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    protected static ?string $title = 'Add staff member';

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $roles = StaffRoles::fromFormState($this->form->getRawState());

        $user = User::query()->create([
            'name' => $data['name'],
            'email' => mb_strtolower(FormData::from($data)->string('email')),
            'phone' => $data['phone'] ?? null,
            'is_active' => (bool) ($data['is_active'] ?? true),
            'password' => Str::password(32),
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();

        try {
            app(StaffRoles::class)->assign($user, $roles, CurrentUser::get());
        } catch (DomainRuleException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();

            throw (new Halt)->rollBackDatabaseTransaction();
        }

        return $user;
    }

    protected function afterCreate(): void
    {
        Password::broker()->sendResetLink(['email' => $this->getRecord()->email]);
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Staff member added – a set-password e-mail has been sent.';
    }
}
