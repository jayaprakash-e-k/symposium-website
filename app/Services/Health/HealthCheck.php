<?php

namespace App\Services\Health;

/**
 * The result of one health check.
 */
final readonly class HealthCheck
{
    public const OK = 'ok';

    public const WARNING = 'warning';

    public const FAILED = 'failed';

    /**
     * @param  self::OK|self::WARNING|self::FAILED  $status
     * @param  array<string, scalar|null>  $meta
     */
    public function __construct(
        public string $key,
        public string $label,
        public string $status,
        public string $message,
        public array $meta = [],
    ) {}

    /**
     * @param  array<string, scalar|null>  $meta
     */
    public static function ok(string $key, string $label, string $message, array $meta = []): self
    {
        return new self($key, $label, self::OK, $message, $meta);
    }

    /**
     * @param  array<string, scalar|null>  $meta
     */
    public static function warning(string $key, string $label, string $message, array $meta = []): self
    {
        return new self($key, $label, self::WARNING, $message, $meta);
    }

    /**
     * @param  array<string, scalar|null>  $meta
     */
    public static function failed(string $key, string $label, string $message, array $meta = []): self
    {
        return new self($key, $label, self::FAILED, $message, $meta);
    }

    public function severity(): int
    {
        return match ($this->status) {
            self::OK => 0,
            self::WARNING => 1,
            self::FAILED => 2,
        };
    }

    /**
     * @return array{key: string, label: string, status: string, message: string, meta: array<string, scalar|null>}
     */
    public function toArray(): array
    {
        return ['key' => $this->key, 'label' => $this->label, 'status' => $this->status, 'message' => $this->message, 'meta' => $this->meta];
    }
}
