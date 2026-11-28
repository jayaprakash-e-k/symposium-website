<?php

namespace App\Filament\Resources\PaperSubmissions\Pages;

use App\Filament\Resources\PaperSubmissions\PaperSubmissionResource;
use App\Models\PaperSubmission;
use App\Support\Csv;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListPaperSubmissions extends ListRecords
{
    protected static string $resource = PaperSubmissionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('exportCsv')->label('Export abstracts (CSV)')->icon(Heroicon::OutlinedArrowDownTray)->color('gray')
                ->authorize(fn (): bool => (bool) auth()->user()?->can('papers.export'))
                ->action(fn (): StreamedResponse => Csv::download('paper-abstracts-'.now()->format('Y-m-d').'.csv', [
                    'Event', 'Title', 'Abstract', 'Leader ID', 'Leader', 'Members', 'College', 'Status',
                ], $this->getTableQueryForExport()->with(['event', 'registration.leader.user', 'registration.members.participant.user'])
                    ->lazyById(200)
                    ->map(fn (PaperSubmission $paper): array => [
                        $paper->event->name,
                        $paper->title,
                        $paper->abstract,
                        $paper->registration->leader->code,
                        $paper->registration->leader->user->name,
                        $paper->registration->members->map(fn ($m) => $m->participant->code.' '.$m->participant->user->name)->implode('; '),
                        $paper->registration->leader->college,
                        $paper->status,
                    ]))),
        ];
    }
}
