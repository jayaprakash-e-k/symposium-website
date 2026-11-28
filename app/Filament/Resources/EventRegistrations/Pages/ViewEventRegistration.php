<?php

namespace App\Filament\Resources\EventRegistrations\Pages;

use App\Filament\Resources\EventRegistrations\EventRegistrationResource;
use App\Filament\Resources\PaperSubmissions\PaperSubmissionResource;
use App\Models\EventRegistration;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;

class ViewEventRegistration extends ViewRecord
{
    protected static string $resource = EventRegistrationResource::class;

    public function getTitle(): string
    {
        /** @var EventRegistration $record */
        $record = $this->getRecord();

        return $record->label().' · '.$record->event->name;
    }

    protected function getHeaderActions(): array
    {
        return [
            EventRegistrationResource::recordEventFeeAction(),
            Action::make('openPaper')
                ->label('Open paper')
                ->icon(Heroicon::OutlinedDocumentText)
                ->color('gray')
                ->visible(fn (EventRegistration $record): bool => $record->paperSubmission !== null && Gate::allows('view', $record->paperSubmission))
                ->url(fn (EventRegistration $record): string => PaperSubmissionResource::getUrl('view', ['record' => $record->paperSubmission])),
            DeleteAction::make()->label('Cancel registration')->icon(Heroicon::OutlinedXCircle)
                ->modalHeading('Cancel this registration?')
                ->modalDescription('All team members are removed from the event. Payments already made are kept.')
                ->modalSubmitActionLabel('Cancel registration'),
        ];
    }
}
