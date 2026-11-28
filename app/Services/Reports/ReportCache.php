<?php

namespace App\Services\Reports;

use App\Support\Money;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Caches built reports for a few minutes.
 *
 * Keys combine the report, its filters, the viewer's event scope and a data version derived
 * from the row count and latest updated_at of every table reports read, so any change to the
 * underlying data produces a new key and is visible immediately without cache tags.
 */
class ReportCache
{
    public const TTL_SECONDS = 300;

    /** @var array<string, bool> */
    private static array $timestamped = [];

    /**
     * Tables whose changes affect report numbers.
     *
     * @var list<string>
     */
    public const TABLES = [
        'events', 'event_registrations', 'registration_members', 'participants', 'payments',
        'feedback', 'event_results', 'paper_submissions', 'coordinator_event', 'departments',
    ];

    /**
     * @return array{data: array{stats: list<array<string, mixed>>, charts: list<array<string, mixed>>, tables: list<array<string, mixed>>}, generated_at: string, cached: bool}
     */
    public function get(Report $report, ReportScope $scope, bool $fresh = false): array
    {
        $key = $this->key($report, $scope);
        $build = fn (): array => ['data' => $report->build($scope), 'generated_at' => now()->toIso8601String()];

        if ($fresh) {
            $payload = $build();
            Cache::put($key, $payload, self::TTL_SECONDS);

            return [...$payload, 'cached' => false];
        }

        $hit = true;
        $payload = Cache::remember($key, self::TTL_SECONDS, function () use ($build, &$hit): array {
            $hit = false;

            return $build();
        });

        return [...$payload, 'cached' => $hit];
    }

    public function key(Report $report, ReportScope $scope): string
    {
        $managed = $scope->user?->managedEventIds();

        return 'reports:'.sha1(json_encode([
            $report::class,
            $scope->from?->toDateString(),
            $scope->until?->toDateString(),
            $scope->departmentId,
            $scope->eventId,
            $scope->category?->value,
            $managed === null ? 'all' : $managed->sort()->values()->all(),
            Money::currency(),
            app()->getLocale(),
            $this->version(),
        ], JSON_THROW_ON_ERROR));
    }

    /**
     * Cheap fingerprint of the reported data: COUNT(*) and MAX(updated_at) per table.
     */
    public function version(): string
    {
        $parts = [];

        foreach (self::TABLES as $table) {
            try {
                $hasTimestamps = self::$timestamped[$table] ??= Schema::hasColumn($table, 'updated_at');
                $row = DB::table($table)->selectRaw($hasTimestamps ? 'COUNT(*) as c, MAX(updated_at) as u' : 'COUNT(*) as c, NULL as u')->first();
                $parts[] = $table.':'.($row->c ?? 0).':'.($row->u ?? '');
            } catch (Throwable) {
                $parts[] = $table.':?';
            }
        }

        return sha1(implode('|', $parts));
    }
}
