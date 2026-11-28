<?php

namespace App\Settings;

use Carbon\CarbonImmutable;
use Spatie\LaravelSettings\Settings;

class ScheduleSettings extends Settings
{
    public ?CarbonImmutable $registration_opens_at;

    public ?CarbonImmutable $registration_closes_at;

    public ?CarbonImmutable $paper_submission_deadline;

    public ?CarbonImmutable $feedback_opens_at;

    public ?CarbonImmutable $results_announced_at;

    /** @phpstan-var array<int, array{label: string, date: string, description?: string|null}> */
    public array $milestones;

    public static function group(): string
    {
        return 'schedule';
    }

    public function registrationWindowIsOpen(?CarbonImmutable $now = null): bool
    {
        $now ??= CarbonImmutable::now();

        if ($this->registration_opens_at !== null && $now->lt($this->registration_opens_at)) {
            return false;
        }

        return $this->registration_closes_at === null || $now->lte($this->registration_closes_at);
    }

    public function paperSubmissionIsOpen(?CarbonImmutable $now = null): bool
    {
        return $this->paper_submission_deadline === null
            || ($now ?? CarbonImmutable::now())->lte($this->paper_submission_deadline);
    }

    public function feedbackIsOpen(?CarbonImmutable $now = null): bool
    {
        return $this->feedback_opens_at === null
            || ($now ?? CarbonImmutable::now())->gte($this->feedback_opens_at);
    }
}
