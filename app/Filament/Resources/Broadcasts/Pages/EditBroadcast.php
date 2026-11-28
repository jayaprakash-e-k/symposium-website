<?php

namespace App\Filament\Resources\Broadcasts\Pages;

use App\Filament\Resources\Broadcasts\BroadcastResource;
use App\Filament\Resources\EmailTemplates\EmailTemplateResource;
use App\Models\Broadcast;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditBroadcast extends EditRecord
{
    protected static string $resource = BroadcastResource::class;

    protected function getHeaderActions(): array
    {
        $current = fn (mixed $record, mixed $livewire): array => EmailTemplateResource::contentFromState($this->form->getState());

        return [
            EmailTemplateResource::previewAction($current),
            EmailTemplateResource::sendTestAction($current),
            BroadcastResource::sendAction()
                ->before(fn (EditBroadcast $livewire) => $livewire->save(shouldRedirect: false, shouldSendSavedNotification: false))
                ->after(fn (EditBroadcast $livewire) => $livewire->redirect(BroadcastResource::getUrl('view', ['record' => $livewire->getRecord()]))),
            DeleteAction::make(),
        ];
    }

    public function mount(int|string $record): void
    {
        parent::mount($record);

        /** @var Broadcast $broadcast */
        $broadcast = $this->getRecord();

        if ($broadcast->status !== 'draft') {
            $this->redirect(BroadcastResource::getUrl('view', ['record' => $broadcast]));
        }
    }
}
