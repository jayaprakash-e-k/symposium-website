<?php

namespace App\Listeners\Audit;

use App\Support\AuditLogger;
use Illuminate\Support\Str;
use Spatie\LaravelSettings\Events\SavingSettings;

/**
 * Records which settings changed (old → new) when a settings group is saved. Encrypted settings
 * (payment keys) and anything credential-like are stored as "[redacted]".
 */
class RecordSettingsChange
{
    public function handle(SavingSettings $event): void
    {
        $settings = $event->settings;
        $encrypted = method_exists($settings, 'encrypted') ? $settings::encrypted() : [];
        $original = $event->originalValues?->all() ?? [];
        $old = [];
        $new = [];

        foreach ($event->properties->all() as $key => $value) {
            $before = $original[$key] ?? null;

            if ($event->originalValues !== null && $this->same($before, $value)) {
                continue;
            }

            $secret = in_array($key, $encrypted, true) || AuditLogger::isSensitive((string) $key);
            $old[$key] = $secret ? ($this->blank($before) ? null : AuditLogger::REDACTED) : $before;
            $new[$key] = $secret ? ($this->blank($value) ? null : AuditLogger::REDACTED) : $value;
        }

        if ($new === []) {
            return;
        }

        $group = $settings::group();

        AuditLogger::log(
            AuditLogger::LOG_SETTINGS,
            'updated',
            Str::headline($group).' settings updated',
            null,
            ['group' => $group, 'old' => $old, 'attributes' => $new],
        );
    }

    private function same(mixed $a, mixed $b): bool
    {
        return json_encode(AuditLogger::normalise($a)) === json_encode(AuditLogger::normalise($b));
    }

    private function blank(mixed $value): bool
    {
        return $value === null || $value === '' || $value === [];
    }
}
