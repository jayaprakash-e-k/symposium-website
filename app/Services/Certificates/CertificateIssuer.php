<?php

namespace App\Services\Certificates;

use App\Enums\Attendance;
use App\Enums\CertificateType;
use App\Enums\RegistrationStatus;
use App\Mail\CertificateMail;
use App\Models\CertificateTemplate;
use App\Models\Coordinator;
use App\Models\Event;
use App\Models\EventResult;
use App\Models\IssuedCertificate;
use App\Models\Participant;
use App\Models\RegistrationMember;
use App\Models\User;
use App\Support\FormData;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Picks the right template and issues certificates (idempotently) to participants, winners and coordinators.
 */
class CertificateIssuer
{
    public const RESULTS_CHANGED = 'Results were changed.';

    public function __construct(private CertificateVariables $variables) {}

    /**
     * Template for a type and event: the event's own choice, then the department default, then the
     * site default. Null means the built-in Classic layout.
     */
    public function templateFor(CertificateType $type, ?Event $event = null): ?CertificateTemplate
    {
        $active = fn (): Builder => CertificateTemplate::query()->active()->where('type', $type->value);

        if ($event !== null) {
            $override = $active()->whereIn('id', DB::table('event_certificate_templates')
                ->where('event_id', $event->getKey())->where('type', $type->value)->select('certificate_template_id'))->first();

            if ($override) {
                return $override;
            }

            if ($event->department_id !== null) {
                $departmentDefault = $active()->where('is_default', true)->where('department_id', $event->department_id)->first();

                if ($departmentDefault) {
                    return $departmentDefault;
                }
            }
        }

        return $active()->where('is_default', true)->whereNull('department_id')->first();
    }

    /**
     * An unsaved certificate with resolved values (no verification code yet).
     */
    public function make(
        CertificateType $type,
        ?Participant $participant = null,
        ?Event $event = null,
        ?EventResult $result = null,
        ?Coordinator $coordinator = null,
        ?User $issuer = null,
    ): IssuedCertificate {
        $issuedAt = now();
        $template = $this->templateFor($type, $event);
        $participant?->loadMissing('user');
        $coordinator?->loadMissing('user');

        $certificate = new IssuedCertificate([
            'type' => $type,
            'certificate_template_id' => $template?->getKey(),
            'participant_id' => $participant?->getKey(),
            'coordinator_id' => $coordinator?->getKey(),
            'event_id' => $event?->getKey(),
            'event_result_id' => $result?->getKey(),
            'position' => $result?->position,
            'recipient_name' => $participant->user->name ?? $coordinator->user->name ?? '',
            'recipient_email' => $participant->user->email ?? $coordinator?->user?->email,
            'data' => $this->snapshot($participant, $event, $result, $coordinator, $issuedAt),
            'signatory_ids' => app(CertificateRenderer::class)->currentSignatoryIds($template),
            'issued_at' => $issuedAt,
            'issued_by' => $issuer?->getKey(),
        ]);

        $certificate->setRelation('template', $template);

        return $certificate;
    }

    /**
     * Issue (or refresh) one certificate. An existing valid certificate for the same person, event
     * and type is returned untouched unless the winning position changed.
     */
    public function issue(
        CertificateType $type,
        ?Participant $participant = null,
        ?Event $event = null,
        ?EventResult $result = null,
        ?Coordinator $coordinator = null,
        ?User $issuer = null,
    ): IssuedCertificate {
        // The certificate prints the event's department (loaded once per event, not per lazy access).
        $event?->loadMissing('departmentRecord');

        return DB::transaction(function () use ($type, $participant, $event, $result, $coordinator, $issuer): IssuedCertificate {
            $existing = IssuedCertificate::query()
                ->where('type', $type->value)
                ->where('event_id', $event?->getKey())
                ->when($participant, fn (Builder $q, Participant $participant) => $q->where('participant_id', $participant->getKey()))
                ->when($coordinator, fn (Builder $q, Coordinator $coordinator) => $q->where('coordinator_id', $coordinator->getKey()))
                ->lockForUpdate()
                ->first();

            $fresh = $this->make($type, $participant, $event, $result, $coordinator, $issuer);

            if ($existing === null) {
                $fresh->save();

                return $fresh;
            }

            $positionChanged = $result !== null && ($existing->position !== $result->position || FormData::intOf($existing->event_result_id) !== $result->id);
            $revokedBySystem = $existing->isRevoked() && $existing->revoked_reason === self::RESULTS_CHANGED;

            if ($positionChanged || $revokedBySystem) {
                $this->refresh($existing, $fresh);
            }

            return $existing;
        });
    }

    /**
     * Issue certificates of a type for an event.
     *
     * @return array{issued: int, existing: int}
     */
    public function issueForEvent(Event $event, CertificateType $type, ?User $issuer = null): array
    {
        return match ($type) {
            CertificateType::Winner => $this->issueWinners($event, $issuer),
            CertificateType::Coordinator => $this->issueCoordinators($event, $issuer),
            default => $this->issueParticipation($event, $issuer),
        };
    }

    /**
     * Participation certificates for every member marked present (cancelled registrations excluded).
     *
     * @return array{issued: int, existing: int}
     */
    public function issueParticipation(Event $event, ?User $issuer = null): array
    {
        $members = $event->members()
            ->where('attendance', Attendance::Present->value)
            ->whereHas('registration', fn (Builder $q) => $q->where('status', '!=', RegistrationStatus::Cancelled->value))
            ->with('participant.user')
            ->get();

        return $this->tally($members->map(fn (RegistrationMember $member): IssuedCertificate => $this->issue(CertificateType::Participation, participant: $member->participant, event: $event, issuer: $issuer)));
    }

    /**
     * Winner certificates for every member of each placed team. Winner certificates of people who
     * are no longer placed are revoked.
     *
     * @return array{issued: int, existing: int}
     */
    public function issueWinners(Event $event, ?User $issuer = null): array
    {
        $results = $event->results()->with('registration.members.participant.user', 'registration.leader.user')->get();
        $issued = collect();

        foreach ($results as $result) {
            foreach ($result->registration->members as $member) {
                $issued->push($this->issue(CertificateType::Winner, participant: $member->participant, event: $event, result: $result, issuer: $issuer));
            }
        }

        IssuedCertificate::query()
            ->where('event_id', $event->getKey())
            ->where('type', CertificateType::Winner->value)
            ->whereNull('revoked_at')
            ->whereNotIn('id', $issued->pluck('id')->all() ?: [0])
            ->update(['revoked_at' => now(), 'revoked_reason' => self::RESULTS_CHANGED]);

        return $this->tally($issued);
    }

    /**
     * @return array{issued: int, existing: int}
     */
    public function issueCoordinators(Event $event, ?User $issuer = null): array
    {
        $coordinators = $event->coordinators()->with('user')->get();

        return $this->tally($coordinators->map(fn (Coordinator $coordinator): IssuedCertificate => $this->issue(CertificateType::Coordinator, event: $event, coordinator: $coordinator, issuer: $issuer)));
    }

    /**
     * The winner certificate for one placed participant (issued on demand, e.g. for the result e-mail).
     */
    public function winnerCertificate(EventResult $result, Participant $participant): IssuedCertificate
    {
        return $this->issue(CertificateType::Winner, participant: $participant, event: $result->event, result: $result);
    }

    public function revoke(IssuedCertificate $certificate, string $reason): void
    {
        $certificate->forceFill(['revoked_at' => now(), 'revoked_reason' => mb_substr(trim($reason), 0, 255)])->save();
    }

    /**
     * Re-issue: current template and details, same verification code, revocation cleared.
     */
    public function reissue(IssuedCertificate $certificate, ?User $issuer = null): IssuedCertificate
    {
        $certificate->loadMissing('participant.user', 'event', 'result', 'coordinator.user');

        $fresh = $this->make($certificate->type, $certificate->participant, $certificate->event, $certificate->result, $certificate->coordinator, $issuer);
        $this->refresh($certificate, $fresh);

        return $certificate;
    }

    /**
     * Queue the certificate e-mail (with the PDF attached) to its recipient.
     */
    public function email(IssuedCertificate $certificate): bool
    {
        if ($certificate->isRevoked() || blank($certificate->recipient_email)) {
            return false;
        }

        Mail::to($certificate->recipient_email, $certificate->recipient_name)->queue(new CertificateMail($certificate));
        $certificate->forceFill(['emailed_at' => now()])->save();

        return true;
    }

    /**
     * @return array<string, string>
     */
    private function snapshot(?Participant $participant, ?Event $event, ?EventResult $result, ?Coordinator $coordinator, CarbonInterface $issuedAt): array
    {
        $values = $this->variables->resolve($participant, $event, $result, $coordinator, $issuedAt);
        unset($values['certificate.code'], $values['certificate.verify_url']);

        return $values;
    }

    private function refresh(IssuedCertificate $existing, IssuedCertificate $fresh): void
    {
        $existing->forceFill([
            'certificate_template_id' => $fresh->certificate_template_id,
            'event_result_id' => $fresh->event_result_id,
            'position' => $fresh->position,
            'recipient_name' => $fresh->recipient_name,
            'recipient_email' => $fresh->recipient_email,
            'data' => $fresh->data,
            'signatory_ids' => $fresh->signatory_ids,
            'issued_at' => $fresh->issued_at,
            'issued_by' => $fresh->issued_by ?? $existing->issued_by,
            'revoked_at' => null,
            'revoked_reason' => null,
        ])->save();

        $existing->unsetRelation('template');
    }

    /**
     * @param  Collection<int, IssuedCertificate>  $certificates
     * @return array{issued: int, existing: int}
     */
    private function tally(Collection $certificates): array
    {
        $issued = $certificates->filter(fn (IssuedCertificate $c): bool => $c->wasRecentlyCreated)->count();

        return ['issued' => $issued, 'existing' => $certificates->count() - $issued];
    }
}
