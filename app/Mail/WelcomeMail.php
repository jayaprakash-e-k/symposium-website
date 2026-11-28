<?php

namespace App\Mail;

use App\Models\Participant;
use App\Services\PdfService;
use App\Settings\ScheduleSettings;
use App\Settings\SymposiumSettings;
use Carbon\CarbonImmutable;
use Illuminate\Mail\Mailables\Attachment;

class WelcomeMail extends BrandedMailable
{
    public function __construct(public Participant $participant) {}

    public function templateKey(): string
    {
        return 'participant.welcome';
    }

    protected function recipient(): array
    {
        $this->participant->loadMissing('user');

        return [$this->participant->user->name, $this->participant->user->email];
    }

    protected function templateVariables(): array
    {
        $this->participant->loadMissing('user');
        $p = $this->participant;
        $keyDates = $this->keyDates();

        return [
            'participant.code' => $p->code,
            'participant.college' => $p->college,
            'participant.department' => $p->department,
            'participant.degree' => $p->degree.' · '.$p->year_of_study,
            'code_box' => $this->blocks()->highlight(__('Your participant ID'), (string) $p->code, __('Share this ID with teammates so they can add you to a team.')),
            'details_table' => $this->blocks()->infoTable([
                __('Name') => $p->user->name,
                __('College') => $p->college,
                __('Department') => $p->department,
                __('Degree / Year') => $p->degree.' · '.$p->year_of_study,
            ]),
            'key_dates_table' => $keyDates === [] ? null : $this->blocks()->infoTable($keyDates),
        ];
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        $participant = $this->participant;

        return [
            Attachment::fromData(fn (): string => app(PdfService::class)->participantPass($participant)->output(), 'participant-pass-'.$participant->code.'.pdf')
                ->withMime('application/pdf'),
        ];
    }

    /**
     * @return array<string, string>
     */
    private function keyDates(): array
    {
        $schedule = app(ScheduleSettings::class);
        $symposium = app(SymposiumSettings::class);
        $format = 'D, d M Y · h:i A';

        $dates = array_filter([
            __('Registration closes') => $schedule->registration_closes_at?->format($format),
            __('Paper submission deadline') => $schedule->paper_submission_deadline?->format($format),
            __('Symposium begins') => $symposium->starts_at?->format($format),
        ]);

        foreach ($schedule->milestones as $milestone) {
            if (filled($milestone['label'] ?? null) && filled($milestone['date'] ?? null)) {
                $dates[$milestone['label']] = rescue(fn () => CarbonImmutable::parse($milestone['date'])->format('D, d M Y'), $milestone['date'], false);
            }
        }

        return $dates;
    }
}
