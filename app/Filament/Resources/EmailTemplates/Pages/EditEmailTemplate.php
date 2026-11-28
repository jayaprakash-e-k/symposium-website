<?php

namespace App\Filament\Resources\EmailTemplates\Pages;

use App\Filament\Resources\EmailTemplates\EmailTemplateResource;
use App\Models\EmailTemplate;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

/**
 * @method EmailTemplate getRecord()
 */
class EditEmailTemplate extends EditRecord
{
    protected static string $resource = EmailTemplateResource::class;

    protected function getHeaderActions(): array
    {
        $current = fn (mixed $record, mixed $livewire): array => EmailTemplateResource::contentFromState($this->form->getState(), $this->getRecord());

        return [
            EmailTemplateResource::previewAction($current),
            EmailTemplateResource::sendTestAction($current),
            EmailTemplateResource::resetAction(),
            DeleteAction::make(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        /** @var EmailTemplate $record */
        $record = $this->getRecord();

        // System templates keep their name/description; mandatory ones stay active.
        if ($record->is_system) {
            unset($data['name'], $data['description']);

            if (! EmailTemplateResource::definition($record)->canDisable) {
                $data['is_active'] = true;
            }
        }

        return $data;
    }

    protected function afterSave(): void
    {
        $this->getRecord()->forceFill(['updated_by' => auth()->id()])->save();
    }
}
