<?php

namespace App\Filament\Resources\Coordinators\Pages;

use App\Exceptions\DomainRuleException;
use App\Filament\Resources\Coordinators\CoordinatorResource;
use App\Filament\Support\StaffRoles;
use App\Models\Coordinator;
use App\Support\CurrentUser;
use App\Support\FormData;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Exceptions\Halt;

class EditCoordinator extends EditRecord
{
    protected static string $resource = CoordinatorResource::class;

    protected ?string $pendingRole = null;

    protected function getHeaderActions(): array
    {
        return [
            CoordinatorResource::resendInvitationAction(),
            DeleteAction::make()
                ->modalDescription('This deletes the coordinator’s login. Their past actions stay recorded.')
                ->using(fn (Coordinator $record) => $record->user->delete()),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var Coordinator $record */
        $record = $this->getRecord();
        $data['role'] = CoordinatorResource::currentRole($record->user);

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->pendingRole = FormData::from($data)->nullableString('role');
        unset($data['role']);

        return $data;
    }

    protected function afterSave(): void
    {
        /** @var Coordinator $record */
        $record = $this->getRecord();

        if ($this->pendingRole === null || ! CurrentUser::get()->can('coordinators.update')) {
            return;
        }

        try {
            app(StaffRoles::class)->assign($record->user, [$this->pendingRole], CurrentUser::get());
        } catch (DomainRuleException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();

            throw (new Halt)->rollBackDatabaseTransaction();
        }
    }
}
