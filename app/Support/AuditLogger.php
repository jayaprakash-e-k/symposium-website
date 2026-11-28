<?php

namespace App\Support;

use BackedEnum;
use DateTimeInterface;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;
use Stringable;
use Throwable;
use UnitEnum;

/**
 * Writes audit log entries (spatie/laravel-activitylog) with the request's IP address and user
 * agent. Values are normalised to scalars and anything that looks like a credential is redacted:
 * the audit log must never become a place where passwords, secrets or tokens can be read.
 */
class AuditLogger
{
    public const REDACTED = '[redacted]';

    /** Log names, used as the "Area" filter in the admin panel. */
    public const LOG_MODEL = 'model';

    public const LOG_SETTINGS = 'settings';

    public const LOG_AUTH = 'auth';

    public const LOG_SECURITY = 'security';

    public const LOG_ACCESS = 'access';

    /** Longest string value kept in a diff. */
    private const MAX_STRING = 500;

    /**
     * Attribute names (case-insensitive substrings) whose values are never stored.
     *
     * @var list<string>
     */
    private const SENSITIVE = ['password', 'secret', 'token', 'recovery', '_signature', 'api_key', 'key_id', 'private_key', 'code_hash', 'otp'];

    /**
     * @param  array<string, mixed>  $properties
     */
    public static function log(string $logName, string $event, string $description, ?Model $subject = null, array $properties = [], ?Model $causer = null): ?Activity
    {
        if (! config('activitylog.enabled', true)) {
            return null;
        }

        try {
            $logger = activity($logName)
                ->event($event)
                ->withProperties([...self::redact($properties), ...self::requestContext()]);

            if ($subject !== null) {
                $logger->performedOn($subject);
            }

            $causer ??= self::currentUser();

            if ($causer !== null) {
                $logger->causedBy($causer);
            } else {
                $logger->causedByAnonymous();
            }

            return $logger->log($description);
        } catch (Throwable $e) {
            // Auditing must never break the action being audited.
            report($e);

            return null;
        }
    }

    public static function isSensitive(string $key): bool
    {
        $key = Str::lower($key);

        foreach (self::SENSITIVE as $needle) {
            if (str_contains($key, $needle)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Redact sensitive keys (at any depth) and normalise values to JSON-friendly scalars.
     *
     * @param  array<array-key, mixed>  $values
     * @return array<array-key, mixed>
     */
    public static function redact(array $values): array
    {
        $clean = [];

        foreach ($values as $key => $value) {
            if (is_string($key) && self::isSensitive($key)) {
                $clean[$key] = $value === null || $value === '' ? $value : self::REDACTED;

                continue;
            }

            $clean[$key] = is_array($value) ? self::redact($value) : self::normalise($value);
        }

        return $clean;
    }

    public static function normalise(mixed $value): mixed
    {
        return match (true) {
            $value === null, is_bool($value), is_int($value), is_float($value) => $value,
            $value instanceof DateTimeInterface => $value->format('Y-m-d H:i:s'),
            $value instanceof BackedEnum => $value->value,
            $value instanceof UnitEnum => $value->name,
            $value instanceof Model => $value->getKey(),
            is_string($value) => Str::limit($value, self::MAX_STRING),
            $value instanceof Stringable => Str::limit((string) $value, self::MAX_STRING),
            is_iterable($value) => self::redact(collect($value)->all()),
            is_object($value) => method_exists($value, 'toArray') ? self::redact((array) $value->toArray()) : $value::class,
            default => get_debug_type($value),
        };
    }

    /**
     * @return array{ip?: string|null, user_agent?: string|null}
     */
    private static function requestContext(): array
    {
        if (app()->runningInConsole() && ! app()->runningUnitTests()) {
            return ['ip' => null, 'user_agent' => 'console'];
        }

        $request = request();

        return [
            'ip' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 200, ''),
        ];
    }

    private static function currentUser(): ?Model
    {
        $user = auth()->user();

        return $user instanceof Authenticatable && $user instanceof Model ? $user : null;
    }
}
