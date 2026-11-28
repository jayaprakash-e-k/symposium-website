<?php

namespace App\Services\Poster;

use App\Settings\SymposiumSettings;
use App\Support\FormData;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

/**
 * Renders the poster page with a headless Chromium and stores it as WebP (site) and PNG (print).
 *
 * Hosts without a browser keep the uploaded poster (or none); the live /poster page still works.
 */
class PosterGenerator
{
    public const DIRECTORY = 'posters';

    public const SCALE = 2;

    /** True while the generator saves its own setting (so that save doesn't trigger another run). */
    public static bool $saving = false;

    public function __construct(private PosterData $data, private SymposiumSettings $symposium) {}

    public function html(): string
    {
        return view('poster.show', [
            ...$this->data->toArray(),
            'width' => PosterData::WIDTH,
            'height' => PosterData::HEIGHT,
        ])->render();
    }

    public function browser(): ?string
    {
        $configured = FormData::textOf(config('symposium.poster_browser'));

        if ($configured !== '') {
            return is_file($configured) && is_executable($configured) ? $configured : null;
        }

        $finder = new ExecutableFinder;

        foreach (['chromium', 'chromium-browser', 'google-chrome', 'google-chrome-stable', 'chrome-headless-shell'] as $name) {
            if ($path = $finder->find($name)) {
                return $path;
            }
        }

        return null;
    }

    public function isAvailable(): bool
    {
        return $this->browser() !== null && function_exists('imagewebp');
    }

    /**
     * Generate the poster unless the content is unchanged. Returns the stored WebP path, or null when unchanged.
     *
     * @throws RuntimeException when no browser is available or rendering fails
     */
    public function generate(bool $force = false): ?string
    {
        $browser = $this->browser() ?? throw new RuntimeException('No Chromium/Chrome browser found. Set POSTER_BROWSER in .env.');
        $html = $this->html();
        $hash = substr(hash('sha256', $html), 0, 16);
        $webp = self::DIRECTORY."/poster-{$hash}.webp";

        if (! $force && $this->symposium->generated_poster === $webp && Storage::disk('public')->exists($webp)) {
            return null;
        }

        $workDir = storage_path('app/private/poster-'.Str::random(12));
        File::ensureDirectoryExists($workDir, 0700);

        try {
            File::put($workDir.'/poster.html', $html);
            $png = $this->screenshot($browser, $workDir);

            $disk = Storage::disk('public');
            $disk->put(self::DIRECTORY."/poster-{$hash}.png", $png);
            $disk->put($webp, $this->toWebp($png));

            $this->removeOldFiles($hash);
            $this->symposium->generated_poster = $webp;
            static::$saving = true;

            try {
                $this->symposium->save();
            } finally {
                static::$saving = false;
            }

            return $webp;
        } finally {
            File::deleteDirectory($workDir);
        }
    }

    /**
     * Generate if possible; never throws (used after settings changes).
     */
    public function refreshQuietly(): void
    {
        if (! $this->isAvailable()) {
            return;
        }

        try {
            $this->generate();
        } catch (\Throwable $e) {
            Log::warning('Poster generation failed: '.$e->getMessage());
        }
    }

    public static function pngPath(?string $webp): ?string
    {
        return $webp ? preg_replace('/\.webp$/', '.png', $webp) : null;
    }

    private function screenshot(string $browser, string $workDir): string
    {
        $output = $workDir.'/poster.png';
        $process = new Process([
            $browser,
            '--headless=new',
            '--disable-gpu',
            '--no-first-run',
            '--no-default-browser-check',
            '--disable-extensions',
            '--hide-scrollbars',
            '--mute-audio',
            '--user-data-dir='.$workDir.'/profile',
            '--force-device-scale-factor='.self::SCALE,
            '--window-size='.PosterData::WIDTH.','.PosterData::HEIGHT,
            '--virtual-time-budget=4000',
            '--screenshot='.$output,
            'file://'.$workDir.'/poster.html',
        ], $workDir, ['HOME' => $workDir]);
        $process->setTimeout(90);
        $process->run();

        if (! is_file($output) || filesize($output) === 0) {
            throw new RuntimeException('The browser did not produce a screenshot: '.Str::limit(trim($process->getErrorOutput()), 300));
        }

        return (string) file_get_contents($output);
    }

    private function toWebp(string $png): string
    {
        $image = imagecreatefromstring($png) ?: throw new RuntimeException('Could not read the rendered poster.');

        ob_start();
        imagewebp($image, null, 88);
        $webp = (string) ob_get_clean();
        imagedestroy($image);

        return $webp;
    }

    private function removeOldFiles(string $keepHash): void
    {
        $disk = Storage::disk('public');

        foreach ($disk->files(self::DIRECTORY) as $file) {
            if (str_starts_with(basename($file), 'poster-') && ! str_contains($file, $keepHash)) {
                $disk->delete($file);
            }
        }
    }
}
