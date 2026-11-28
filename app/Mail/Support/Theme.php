<?php

namespace App\Mail\Support;

use App\Settings\BrandingSettings;
use Illuminate\Support\Facades\Storage;

/**
 * Branding values for e-mails and PDFs, sanitised for safe use in inline CSS.
 */
class Theme
{
    public function __construct(public BrandingSettings $branding) {}

    public function primary(): string
    {
        return $this->color($this->branding->primary_color, '#4f46e5');
    }

    public function secondary(): string
    {
        return $this->color($this->branding->secondary_color, '#0f172a');
    }

    public function accent(): string
    {
        return $this->color($this->branding->accent_color, '#f59e0b');
    }

    /**
     * Readable text colour (black or white) on top of the primary colour.
     */
    public function onPrimary(): string
    {
        return $this->isLight($this->primary()) ? '#111827' : '#ffffff';
    }

    /**
     * Very light tint of the primary colour for panels and table headers.
     */
    public function tint(float $amount = 0.92): string
    {
        [$r, $g, $b] = $this->rgb($this->primary());

        $mix = fn (int $c): int => (int) round($c + (255 - $c) * $amount);

        return sprintf('#%02x%02x%02x', $mix($r), $mix($g), $mix($b));
    }

    /**
     * Public URL of the main logo (symposium logo first, then the college logo) for e-mails.
     */
    public function logoUrl(): ?string
    {
        $path = $this->firstExisting([$this->branding->symposium_logo, $this->branding->college_logo]);

        return $path === null ? null : Storage::disk('public')->url($path);
    }

    /**
     * Base64 data URI of a logo for PDFs (dompdf remote fetching stays disabled).
     *
     * @param  'symposium'|'college'|'accreditation'  $which
     */
    public function logoDataUri(string $which = 'symposium'): ?string
    {
        $candidates = match ($which) {
            'college' => [$this->branding->college_logo],
            'accreditation' => [$this->branding->accreditation_logo],
            default => [$this->branding->symposium_logo, $this->branding->college_logo],
        };

        $path = $this->firstExisting($candidates);

        if ($path === null) {
            return null;
        }

        $disk = Storage::disk('public');
        $mime = $disk->mimeType($path);

        if (! in_array($mime, ['image/png', 'image/jpeg', 'image/gif'], true) || $disk->size($path) > 2 * 1024 * 1024) {
            return null;
        }

        return 'data:'.$mime.';base64,'.base64_encode((string) $disk->get($path));
    }

    /**
     * @param  array<int, string|null>  $paths
     */
    private function firstExisting(array $paths): ?string
    {
        foreach ($paths as $path) {
            if (filled($path) && Storage::disk('public')->exists($path)) {
                return $path;
            }
        }

        return null;
    }

    private function color(?string $value, string $fallback): string
    {
        $value = trim((string) $value);

        if (preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/i', $value) !== 1) {
            return $fallback;
        }

        if (strlen($value) === 4) {
            $value = '#'.$value[1].$value[1].$value[2].$value[2].$value[3].$value[3];
        }

        return strtolower($value);
    }

    /**
     * @return array{0: int, 1: int, 2: int}
     */
    private function rgb(string $hex): array
    {
        return [intval(substr($hex, 1, 2), 16), intval(substr($hex, 3, 2), 16), intval(substr($hex, 5, 2), 16)];
    }

    private function isLight(string $hex): bool
    {
        [$r, $g, $b] = $this->rgb($hex);

        return (0.299 * $r + 0.587 * $g + 0.114 * $b) > 170;
    }
}
