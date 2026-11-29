<?php

namespace App\Services\Pwa;

use App\Settings\BrandingSettings;
use App\Settings\SymposiumSettings;
use App\Support\Branding;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * App icons for the installable participant app: the symposium (or college) logo on a white tile,
 * or a monogram in the brand colour when there is no usable raster logo. Regenerated automatically
 * when the branding changes (the file names carry a hash of it).
 */
class PwaIcons
{
    public const DIRECTORY = 'pwa';

    /** @var array<string, array{size: int<1, max>, maskable: bool}> */
    public const ICONS = [
        'icon-192' => ['size' => 192, 'maskable' => false],
        'icon-512' => ['size' => 512, 'maskable' => false],
        'maskable-512' => ['size' => 512, 'maskable' => true],
        'apple-touch-180' => ['size' => 180, 'maskable' => false],
    ];

    public function __construct(private BrandingSettings $branding, private SymposiumSettings $symposium) {}

    /**
     * Public URL of an icon, generating the set first when needed.
     */
    public function url(string $name): string
    {
        $this->ensure();

        return Branding::url($this->path($name)) ?? '';
    }

    /**
     * @return list<array{src: string, sizes: string, type: string, purpose: string}>
     */
    public function manifestIcons(): array
    {
        $icons = [];

        foreach (self::ICONS as $name => $spec) {
            if ($name === 'apple-touch-180') {
                continue;
            }

            $icons[] = [
                'src' => $this->url($name),
                'sizes' => $spec['size'].'x'.$spec['size'],
                'type' => 'image/png',
                'purpose' => $spec['maskable'] ? 'maskable' : 'any',
            ];
        }

        return $icons;
    }

    public function ensure(): void
    {
        $disk = Storage::disk('public');

        if ($disk->exists($this->path('maskable-512'))) {
            return;
        }

        $logo = $this->logoImage();

        foreach (self::ICONS as $name => $spec) {
            $disk->put($this->path($name), $this->render($spec['size'], $spec['maskable'], $logo));
        }

        if ($logo !== null) {
            imagedestroy($logo);
        }

        // Remove icons of earlier branding.
        foreach ($disk->files(self::DIRECTORY) as $file) {
            if (! str_contains($file, '-'.$this->version().'.png')) {
                $disk->delete($file);
            }
        }
    }

    public function path(string $name): string
    {
        return self::DIRECTORY.'/'.$name.'-'.$this->version().'.png';
    }

    /**
     * Changes whenever anything shown on the icon changes.
     */
    public function version(): string
    {
        $logo = $this->logoPath();
        $mtime = $logo !== null && Storage::disk('public')->exists($logo) ? Storage::disk('public')->lastModified($logo) : 0;

        return substr(hash('sha256', implode('|', [$logo, $mtime, $this->brandColour(), $this->symposium->name, 'v1'])), 0, 12);
    }

    public function brandColour(): string
    {
        return Branding::color($this->branding->primary_color, '#4f46e5');
    }

    private function logoPath(): ?string
    {
        foreach ([$this->branding->symposium_logo, $this->branding->college_logo] as $path) {
            if (is_string($path) && $path !== '' && in_array(Str::lower(pathinfo($path, PATHINFO_EXTENSION)), ['png', 'jpg', 'jpeg', 'webp'], true)) {
                return $path;
            }
        }

        return null;
    }

    private function logoImage(): ?\GdImage
    {
        $path = $this->logoPath();

        if ($path === null || ! Storage::disk('public')->exists($path)) {
            return null;
        }

        $image = @imagecreatefromstring((string) Storage::disk('public')->get($path));

        return $image === false ? null : $image;
    }

    /**
     * @param  int<1, max>  $size
     */
    private function render(int $size, bool $maskable, ?\GdImage $logo): string
    {
        $canvas = imagecreatetruecolor($size, $size);

        if ($canvas === false) {
            throw new RuntimeException('Could not create the app icon.');
        }

        imagealphablending($canvas, true);
        imagesavealpha($canvas, true);

        [$r, $g, $b] = $this->rgb($logo === null ? $this->brandColour() : '#ffffff');
        $background = imagecolorallocate($canvas, $r, $g, $b);

        if ($background === false) {
            throw new RuntimeException('Could not allocate the icon colour.');
        }

        imagefilledrectangle($canvas, 0, 0, $size, $size, $background);

        // Maskable icons keep their content inside the central 80% "safe zone".
        $inner = (int) round($size * ($maskable ? 0.62 : 0.78));

        $logo === null ? $this->monogram($canvas, $size, $inner) : $this->placeLogo($canvas, $logo, $size, $inner);

        ob_start();
        imagepng($canvas, null, 9);
        $png = (string) ob_get_clean();
        imagedestroy($canvas);

        return $png;
    }

    private function placeLogo(\GdImage $canvas, \GdImage $logo, int $size, int $inner): void
    {
        $width = imagesx($logo);
        $height = imagesy($logo);
        $scale = min($inner / max(1, $width), $inner / max(1, $height));
        $w = max(1, (int) round($width * $scale));
        $h = max(1, (int) round($height * $scale));

        imagecopyresampled($canvas, $logo, intdiv($size - $w, 2), intdiv($size - $h, 2), 0, 0, $w, $h, $width, $height);
    }

    private function monogram(\GdImage $canvas, int $size, int $inner): void
    {
        $letters = Str::upper(Str::substr(preg_replace('/[^\pL\pN]/u', '', $this->symposium->name) ?: 'S', 0, 2));
        $white = imagecolorallocate($canvas, 255, 255, 255);
        $font = public_path('fonts/pdf/space-grotesk-700.ttf');

        if ($white === false) {
            return;
        }

        if (! is_file($font) || ! function_exists('imagettftext')) {
            imagestring($canvas, 5, intdiv($size, 2) - 8, intdiv($size, 2) - 8, $letters, $white);

            return;
        }

        $fontSize = $inner * (Str::length($letters) > 1 ? 0.42 : 0.6);
        $box = imagettfbbox($fontSize, 0, $font, $letters);

        if ($box === false) {
            return;
        }

        $textWidth = $box[2] - $box[0];
        $textHeight = $box[1] - $box[7];
        imagettftext($canvas, $fontSize, 0, (int) round(($size - $textWidth) / 2 - $box[0]), (int) round(($size + $textHeight) / 2 - $box[1]), $white, $font, $letters);
    }

    /**
     * @return array{0: int<0, 255>, 1: int<0, 255>, 2: int<0, 255>}
     */
    private function rgb(string $hex): array
    {
        $hex = ltrim($hex, '#');

        if (strlen($hex) === 3) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }

        $channel = fn (int $offset): int => max(0, min(255, intval(substr($hex, $offset, 2), 16)));

        return [$channel(0), $channel(2), $channel(4)];
    }
}
