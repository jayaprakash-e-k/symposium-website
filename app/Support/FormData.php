<?php

namespace App\Support;

use BackedEnum;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Support\Arr;

/**
 * Typed reads from untyped input: Filament form state, settings arrays and JSON columns.
 *
 * Every reader returns a value of the promised type, falling back to a default when the input is
 * missing or has an unexpected shape. Keys may use dot notation for nested values.
 */
final class FormData
{
    /**
     * @param  array<array-key, mixed>  $data
     */
    private function __construct(private readonly array $data) {}

    public static function from(mixed $data): self
    {
        return new self(is_array($data) ? $data : []);
    }

    /**
     * @return array<array-key, mixed>
     */
    public function all(): array
    {
        return $this->data;
    }

    public function has(string $key): bool
    {
        return Arr::has($this->data, $key);
    }

    public function get(string $key): mixed
    {
        return Arr::get($this->data, $key);
    }

    /**
     * A string (numbers and backed enums are converted); the default for anything else.
     */
    public function string(string $key, string $default = ''): string
    {
        return self::toString($this->get($key)) ?? $default;
    }

    /**
     * A non-empty string, or null.
     */
    public function nullableString(string $key): ?string
    {
        $value = self::toString($this->get($key));

        return $value === null || trim($value) === '' ? null : $value;
    }

    public function int(string $key, int $default = 0): int
    {
        return $this->nullableInt($key) ?? $default;
    }

    public function nullableInt(string $key): ?int
    {
        $value = $this->get($key);

        if (is_int($value)) {
            return $value;
        }

        if ((is_string($value) || is_float($value)) && is_numeric($value)) {
            return (int) $value;
        }

        return null;
    }

    /**
     * A number for money and other decimal input ("12.50", 12.5, 12); 0 when blank.
     */
    public function number(string $key): float
    {
        $value = $this->get($key);

        return (is_int($value) || is_float($value) || (is_string($value) && is_numeric($value))) ? (float) $value : 0.0;
    }

    public function bool(string $key, bool $default = false): bool
    {
        $value = $this->get($key);

        if ($value === null || $value === '') {
            return $default;
        }

        return filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? $default;
    }

    /**
     * A date from a picker value (string or date object); null when blank or invalid.
     */
    public function date(string $key): ?CarbonImmutable
    {
        $value = $this->get($key);

        if ($value instanceof DateTimeInterface) {
            return CarbonImmutable::instance($value);
        }

        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return CarbonImmutable::parse($value);
        } catch (\Throwable) {
            return null;
        }
    }

    public function section(string $key): self
    {
        return self::from($this->get($key));
    }

    /**
     * Repeater rows (each an array), in order.
     *
     * @return list<self>
     */
    public function rows(string $key): array
    {
        $value = $this->get($key);

        if (! is_array($value)) {
            return [];
        }

        return array_values(array_map(self::from(...), array_filter($value, is_array(...))));
    }

    /**
     * Non-empty strings, in order (tags, multi-selects, simple repeaters).
     *
     * @return list<string>
     */
    public function strings(string $key): array
    {
        $value = $this->get($key);

        if (! is_array($value)) {
            return [];
        }

        $strings = [];

        foreach ($value as $item) {
            $string = self::toString($item);

            if ($string !== null && trim($string) !== '') {
                $strings[] = $string;
            }
        }

        return $strings;
    }

    /**
     * Integers, in order (ids from multi-selects; numeric strings are converted).
     *
     * @return list<int>
     */
    public function ints(string $key): array
    {
        $value = $this->get($key);

        if (! is_array($value)) {
            return [];
        }

        $ints = [];

        foreach ($value as $item) {
            if (is_int($item)) {
                $ints[] = $item;
            } elseif (is_string($item) && ctype_digit($item)) {
                $ints[] = (int) $item;
            }
        }

        return $ints;
    }

    /**
     * Single-value readers, for Filament `$get()` and other loose values.
     */
    public static function textOf(mixed $value, string $default = ''): string
    {
        return self::from(['v' => $value])->string('v', $default);
    }

    public static function nullableTextOf(mixed $value): ?string
    {
        return self::from(['v' => $value])->nullableString('v');
    }

    public static function intOf(mixed $value, int $default = 0): int
    {
        return self::from(['v' => $value])->int('v', $default);
    }

    public static function numberOf(mixed $value): float
    {
        return self::from(['v' => $value])->number('v');
    }

    public static function boolOf(mixed $value, bool $default = false): bool
    {
        return self::from(['v' => $value])->bool('v', $default);
    }

    public static function dateOf(mixed $value): ?CarbonImmutable
    {
        return self::from(['v' => $value])->date('v');
    }

    private static function toString(mixed $value): ?string
    {
        return match (true) {
            is_string($value) => $value,
            is_int($value), is_float($value) => (string) $value,
            $value instanceof BackedEnum => (string) $value->value,
            $value instanceof \Stringable => (string) $value,
            default => null,
        };
    }
}
