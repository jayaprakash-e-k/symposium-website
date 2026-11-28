<?php

namespace App\Filament\Resources\Users\Pages;

use App\Exceptions\DomainRuleException;
use App\Filament\Resources\Users\UserResource;
use App\Filament\Support\StaffRoles;
use App\Models\User;
use App\Support\CurrentUser;
use App\Support\FormData;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Exceptions\Halt;
use Illuminate\Support\Facades\Gate;

/**
 * @method User getRecord()
 */
class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    /** @var list<string> */
    protected array $pendingRoles = [];

    protected function getHeaderActions(): array
    {
        return [
            UserResource::sendResetLinkAction(),
            UserResource::resetTwoFactorAction(),
            DeleteAction::make()
                ->visible(fn (User $record): bool => Gate::allows('delete', $record) && ! app(StaffRoles::class)->isLastActiveSuperAdmin($record)),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var User $record */
        $record = $this->getRecord();
        $data['roles'] = $record->roles->pluck('name')->all();

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        /** @var User $record */
        $record = $this->getRecord();
        $this->pendingRoles = StaffRoles::fromFormState($this->form->getRawState());

        // Never let anyone lock themselves (or the last super admin) out.
        if (($record->is(auth()->user()) || app(StaffRoles::class)->isLastActiveSuperAdmin($record))) {
            $data['is_active'] = true;
        }

        $data['email'] = mb_strtolower(FormData::from($data)->string('email'));

        return $data;
    }

    protected function afterSave(): void
    {
        try {
            app(StaffRoles::class)->assign($this->getRecord(), $this->pendingRoles, CurrentUser::get());
        } catch (DomainRuleException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();

            throw (new Halt)->rollBackDatabaseTransaction();
        }
    }
}
