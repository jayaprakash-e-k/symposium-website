<?php

namespace App\Filament\Resources\Participants\Pages;

use App\Actions\ImportParticipants;
use App\Actions\RegisterParticipant;
use App\Enums\ParticipantSource;
use App\Filament\Resources\Participants\ParticipantResource;
use App\Models\Participant;
use App\Models\User;
use App\Services\PdfService;
use App\Settings\SymposiumSettings;
use App\Support\Csv;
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
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListParticipants extends ListRecords
{
    protected static string $resource = ParticipantResource::class;

    protected ?string $subheading = 'Everyone registered for the symposium.';

    protected function getHeaderActions(): array
    {
        return [
            $this->onSpotRegistrationAction(),
            $this->importAction(),
            ActionGroup::make([
                Action::make('exportCsv')->label('Export CSV')->icon(Heroicon::OutlinedTableCells)
                    ->authorize(fn (): bool => Gate::allows('export', Participant::class))
                    ->action(fn (): StreamedResponse => $this->exportCsv()),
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
                TextInput::make('phone')->tel()->regex('/^[6-9][0-9]{9}$/'),
                ...ParticipantResource::academicFields(),
                Toggle::make('send_password_link')->label('E-mail a set-password link')->default(true),
            ])
            ->action(function (array $data, RegisterParticipant $register): void {
                Gate::authorize('create', Participant::class);

                $participant = $register->handle(
                    [...$data, 'email' => mb_strtolower($data['email']), 'password' => Str::password(32)],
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
            ->label('Import CSV')
            ->icon(Heroicon::OutlinedArrowUpTray)
            ->color('gray')
            ->modalHeading('Import participants')
            ->modalSubmitActionLabel('Import')
            ->authorize(fn (): bool => Gate::allows('import', Participant::class))
            ->modalDescription('Columns: '.implode(', ', ImportParticipants::HEADERS).'. Existing e-mails are skipped. Each new participant receives a set-password e-mail.')
            ->schema([
                FileUpload::make('file')
                    ->disk('local')
                    ->directory('imports')
                    ->visibility('private')
                    ->acceptedFileTypes(['text/csv', 'text/plain', 'application/vnd.ms-excel'])
                    ->maxSize(2048)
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

                Notification::make()
                    ->title("Imported {$result['imported']}, skipped {$result['skipped']} existing")
                    ->body(collect($result['errors'])->take(10)->implode("\n") ?: null)
                    ->color($result['errors'] === [] ? 'success' : 'warning')
                    ->persistent($result['errors'] !== [])
                    ->send();
            });
    }

    private function exportCsv(): StreamedResponse
    {
        $rows = $this->getTableQueryForExport()->with('user')->lazyById(500)->map(fn (Participant $p): array => [
            $p->code, $p->user->name, $p->user->email, $p->user->phone, $p->college, $p->department,
            $p->degree, $p->year_of_study, $p->college_roll_no, $p->fee_paid_at !== null, $p->created_at,
        ]);

        return Csv::download('participants-'.now()->format('Y-m-d').'.csv', [
            'ID', 'Name', 'Email', 'Phone', 'College', 'Department', 'Degree', 'Year', 'Roll no', 'Fee paid', 'Registered at',
        ], $rows);
    }

    private function exportPdf(): StreamedResponse
    {
        $participants = $this->getTableQueryForExport()->with('user')->orderBy('id')->get();
        $title = app(SymposiumSettings::class)->fullName().' – Participants';
        $pdf = app(PdfService::class)->participantList($participants, $title);

        return response()->streamDownload(fn () => print ($pdf->output()), 'participants-'.now()->format('Y-m-d').'.pdf', [
            'Content-Type' => 'application/pdf',
        ]);
    }
}
