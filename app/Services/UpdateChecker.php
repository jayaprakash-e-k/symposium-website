<?php

namespace App\Services;

use App\Support\FormData;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * Checks the open-source repository's latest GitHub release against the installed version.
 */
class UpdateChecker
{
    public const CACHE_KEY = 'system.update-check';

    /**
     * @return array{status: 'not_configured'|'unreachable'|'up_to_date'|'update_available', current: string, repository: ?string, latest?: string, name?: ?string, published_at?: ?string, notes_html?: string, url?: ?string, checked_at: string, error?: string}
     */
    public function check(bool $force = false): array
    {
        $repository = $this->repository();
        $current = $this->currentVersion();

        if ($repository === null) {
            return ['status' => 'not_configured', 'current' => $current, 'repository' => null, 'checked_at' => now()->toIso8601String()];
        }

        if ($force) {
            Cache::forget(self::CACHE_KEY);
        }

        return Cache::remember(self::CACHE_KEY, now()->addHour(), fn (): array => $this->fetch($repository, $current));
    }

    public function currentVersion(): string
    {
        return FormData::textOf(config('symposium.version'), 'dev');
    }

    /**
     * "owner/repo" when it is well-formed, otherwise null (never interpolate arbitrary input into the URL).
     */
    public function repository(): ?string
    {
        $repository = trim(FormData::textOf(config('symposium.update_repository')));

        return preg_match('/^[A-Za-z0-9_.-]+\/[A-Za-z0-9_.-]+$/', $repository) === 1 ? $repository : null;
    }

    public static function normalise(string $version): string
    {
        return ltrim(trim($version), 'vV');
    }

    /**
     * @return array{status: 'not_configured'|'unreachable'|'up_to_date'|'update_available', current: string, repository: ?string, latest?: string, name?: ?string, published_at?: ?string, notes_html?: string, url?: ?string, checked_at: string, error?: string}
     */
    private function fetch(string $repository, string $current): array
    {
        $base = ['current' => $current, 'repository' => $repository, 'checked_at' => now()->toIso8601String()];

        try {
            $response = Http::timeout(8)
                ->retry(1, 300, throw: false)
                ->withHeaders(['User-Agent' => 'SymposiumApp/'.$current, 'Accept' => 'application/vnd.github+json'])
                ->get("https://api.github.com/repos/{$repository}/releases/latest");
        } catch (Throwable $e) {
            return [...$base, 'status' => 'unreachable', 'error' => 'Could not reach GitHub.'];
        }

        if (! $response->successful()) {
            return [...$base, 'status' => 'unreachable', 'error' => $response->status() === 404 ? 'No published release found for this repository.' : 'GitHub responded with HTTP '.$response->status().'.'];
        }

        $tag = FormData::textOf($response->json('tag_name'));

        if ($tag === '') {
            return [...$base, 'status' => 'unreachable', 'error' => 'The latest release has no version tag.'];
        }

        $latest = self::normalise($tag);
        $url = FormData::textOf($response->json('html_url'));

        return [
            ...$base,
            'status' => version_compare($latest, self::normalise($current), '>') ? 'update_available' : 'up_to_date',
            'latest' => $tag,
            'name' => is_string($response->json('name')) ? $response->json('name') : null,
            'published_at' => is_string($response->json('published_at')) ? $response->json('published_at') : null,
            'notes_html' => Str::markdown(Str::limit(FormData::textOf($response->json('body')), 20000), ['html_input' => 'escape', 'allow_unsafe_links' => false]),
            'url' => str_starts_with($url, 'https://github.com/') ? $url : null,
        ];
    }
}
