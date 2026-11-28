<?php

namespace App\Filament\Resources\Participants\Pages;

use App\Actions\ImportParticipants;
use App\Actions\RegisterParticipant;
use App\Enums\ParticipantSource;
use App\Exports\ExportFormat;
use App\Exports\ParticipantsExport;
use App\Exports\ParticipantsImportTemplate;
use App\Exports\SpreadsheetExportAction;
use App\Filament\Resources\Participants\ParticipantResource;
use App\Models\Participant;
use App\Models\User;
use App\Services\PdfService;
use App\Settings\RegionalSettings;
use App\Settings\SymposiumSettings;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListParticipants extends ListRecords
{
    protected static string $resource = ParticipantResource::class;

    protected ?string $subheading = 'Everyone registered for the symposium.';

    protected function getHeaderActions(): array
    {
        return [
            $this->onSpotRegistrationAction(),
            ActionGroup::make([
                $this->importAction(),
                Action::make('downloadImportTemplate')
                    ->label('Download import template')
                    ->icon(Heroicon::OutlinedDocumentArrowDown)
                    ->authorize(fn (): bool => Gate::allows('import', Participant::class))
                    ->action(fn (): BinaryFileResponse => (new ParticipantsImportTemplate)->download('participant-import-template')),
            ])->label('Import')->icon(Heroicon::OutlinedArrowUpTray)->color('gray')->button()
                ->visible(fn (): bool => Gate::allows('import', Participant::class)),
            ActionGroup::make([
                SpreadsheetExportAction::make()
                    ->authorize(fn (): bool => Gate::allows('export', Participant::class))
                    ->action(fn (array $data): BinaryFileResponse => (new ParticipantsExport($this->getTableQueryForExport()))
                        ->as(ExportFormat::fromData($data))
                        ->download('participants')),
                Action::make('exportPdf')->label('Export PDF')->icon(Heroicon::OutlinedDocumentText)
                    ->authorize(fn (): bool => Gate::allows('export', Participant::class))
                    ->action(fn (): StreamedResponse => $this->exportPdf()),
            ])->label('Export')->icon(Heroicon::OutlinedArrowDownTray)->color('gray')->button()
                ->visible(fn (): bool => Gate::allows('export', Participant::class)),
        ];
    }

    private function onSpotRegistrationAction(): Action
    {
        return Action::make('onSpot')
            ->label('On-spot registration')
            ->icon(Heroicon::OutlinedUserPlus)
            ->authorize(fn (): bool => Gate::allows('create', Participant::class))
            ->schema([
                TextInput::make('name')->required()->maxLength(120),
                TextInput::make('email')->email()->required()->maxLength(150)->unique(User::class, 'email'),
                TextInput::make('phone')->tel()->maxLength(20)->regex(fn (): string => app(RegionalSettings::class)->phoneFormat()->pattern()),
                ...ParticipantResource::academicFields(),
                Toggle::make('send_password_link')->label('E-mail a set-password link')->default(true),
            ])
            ->action(function (array $data, RegisterParticipant $register): void {
                Gate::authorize('create', Participant::class);

                $participant = $register->handle(
                    RegisterParticipant::input([...$data, 'email' => mb_strtolower($data['email']), 'password' => Str::password(32)]),
                    ParticipantSource::Onspot,
                    markVerified: true,
                );

                if ($data['send_password_link'] ?? false) {
                    Password::broker()->sendResetLink(['email' => $participant->user->email]);
                }

                Notification::make()->success()->title("Registered {$participant->code}")->send();
            });
    }

    private function importAction(): Action
    {
        return Action::make('import')
            ->label('Import participants')
            ->icon(Heroicon::OutlinedArrowUpTray)
            ->color('gray')
            ->modalHeading('Import participants')
            ->modalSubmitActionLabel('Import')
            ->authorize(fn (): bool => Gate::allows('import', Participant::class))
            ->modalDescription('Excel (.xlsx) or CSV with the headings '.implode(', ', ImportParticipants::HEADERS).' (download the template from the Import menu). Up to '.ImportParticipants::MAX_ROWS.' rows; existing e-mails are skipped. Each new participant receives a set-password e-mail.')
            ->schema([
                FileUpload::make('file')
                    ->disk('local')
                    ->directory('imports')
                    ->visibility('private')
                    ->acceptedFileTypes(['text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])
                    ->rule('extensions:csv,xlsx')
                    ->maxSize(5120)
                    ->required(),
                Toggle::make('send_invites')->label('Send set-password e-mails')->default(true),
            ])
            ->action(function (array $data, ImportParticipants $import): void {
                Gate::authorize('import', Participant::class);

                $disk = Storage::disk('local');

                try {
                    $result = $import->handle($disk->path($data['file']), (bool) ($data['send_invites'] ?? true));
                } finally {
                    $disk->delete($data['file']);
                }

                $notification = Notification::make()
                    ->title("Imported {$result['imported']}, skipped {$result['skipped']} existing")
                    ->body(collect($result['errors'])->take(10)->implode("\n") ?: null)
                    ->color($result['errors'] === [] ? 'success' : 'warning');

                // Keep the notification open only when there are row errors to read.
                if ($result['errors'] !== []) {
                    $notification->persistent();
                }

                $notification->send();
            });
    }

    private function exportPdf(): StreamedResponse
    {
        $participants = $this->getTableQueryForExport()->with('user')->orderBy('id')->get()->whereInstanceOf(Participant::class);
        $title = app(SymposiumSettings::class)->fullName().' – Participants';
        $pdf = app(PdfService::class)->participantList($participants, $title);

        return response()->streamDownload(fn () => print ($pdf->output()), 'participants-'.now()->format('Y-m-d').'.pdf', [
            'Content-Type' => 'application/pdf',
        ]);
    }
}
