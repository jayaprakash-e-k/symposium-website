<?php

namespace App\Jobs;

use App\Services\Poster\PosterGenerator;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Regenerates the poster after content changes (skipped when no browser is available or nothing changed).
 */
class GeneratePosterJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $uniqueFor = 120;

    public int $tries = 1;

    public function handle(PosterGenerator $generator): void
    {
        $generator->refreshQuietly();
    }

    /**
     * Queue it, or run it after the response when the queue is synchronous (shared hosting).
     */
    public static function request(): void
    {
        if (! app(PosterGenerator::class)->isAvailable()) {
            return;
        }

        config('queue.default') === 'sync'
            ? static::dispatchAfterResponse()
            : static::dispatch()->delay(now()->addSeconds(15));
    }
}
