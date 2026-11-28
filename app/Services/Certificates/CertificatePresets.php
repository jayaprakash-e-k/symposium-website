<?php

namespace App\Services\Certificates;

use App\Enums\CertificateType;
use App\Models\CertificateTemplate;
use App\Services\Signatures\SignatureImages;
use App\Settings\BrandingSettings;
use App\Settings\SymposiumSettings;
use App\Support\Branding;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * The template gallery: ready-made certificate designs (a background in resources/certificate-presets
 * plus a text layout) that become ordinary, editable certificate templates when chosen.
 *
 * Backgrounds are 256-colour PNGs, so a design's key colour can be swapped for the college's brand
 * colour by rewriting the palette (no image library beyond GD needed).
 *
 * @phpstan-type SlotDefinition array{0: float|int, 1: float|int, 2: float|int, 3: float|int, 4: string, 5: string, 6: string, 7: string}
 * @phpstan-type ExtraDefinition array{0: string, 1: float|int, 2: float|int, 3: float|int, 4: float|int, 5: string, 6: string, 7: string, 8: string}
 * @phpstan-type PresetField array{content: string, x_mm: float|int, y_mm: float|int, width_mm: float|int, font: string, size_pt: float|int, bold: bool, italic: bool, color: string, align: string, uppercase: bool}
 */
class CertificatePresets
{
    public const DIRECTORY = 'certificate-presets';

    private const INK = '#111113';

    private const SOFT = '#5b5a57';

    private const GREY = '#4b5563';

    private const GOLD = '#a8842f';

    /**
     * Subtitle and sentence per certificate type.
     *
     * @var array<string, array{0: string, 1: string}>
     */
    private const WORDING = [
        'participation' => ['of Participation', 'of {{ participant.college }}, for participating in {{ event.name }} at {{ symposium.full_name }}, held on {{ event.date }}.'],
        'winner' => ['of Achievement', 'of {{ participant.college }}, for securing {{ position }} in {{ event.name }} at {{ symposium.full_name }}, held on {{ event.date }}.'],
        'merit' => ['of Merit', 'of {{ participant.college }}, for an outstanding performance in {{ event.name }} at {{ symposium.full_name }}, held on {{ event.date }}.'],
        'coordinator' => ['of Appreciation', 'for serving as {{ coordinator.role }} and helping to make {{ symposium.full_name }} a success.'],
        'custom' => ['of Recognition', 'in recognition of a valued contribution to {{ symposium.full_name }}.'],
    ];

    public function __construct(private BrandingSettings $branding, private SymposiumSettings $symposium) {}

    /**
     * Each slot is [x mm, y mm, width mm, size pt, font, colour, align, style], where colour may be
     * the token "key" or "accent" and style is any of b (bold), i (italic), u (uppercase).
     *
     * @return array<string, array{name: string, description: string, key: ?string, accent: ?string, paper: string, qr: array{0: float|int, 1: float|int, 2: float|int}, slots: array<string, SlotDefinition>, extras?: list<ExtraDefinition>}>
     */
    public function all(): array
    {
        return [
            'editorial' => [
                'name' => 'Editorial',
                'description' => 'Matches the website: warm paper, ink rules and mono labels.',
                'key' => '#4f46e5', 'accent' => '#f59e0b', 'paper' => '#f4f2ec',
                'qr' => [250, 141, 30],
                'slots' => [
                    'college' => [24, 21.5, 190, 8, 'jetbrains', self::SOFT, 'left', 'u'],
                    'title' => [24, 28, 215, 54, 'grotesk', self::INK, 'left', 'b'],
                    'subtitle' => [24, 53, 215, 30, 'grotesk', 'key', 'left', 'b'],
                    'presented' => [24, 90, 200, 8, 'jetbrains', self::SOFT, 'left', 'u'],
                    'name' => [24, 96, 215, 34, 'grotesk', self::INK, 'left', 'b'],
                    'body' => [24, 116, 205, 13, 'instrument', self::SOFT, 'left', ''],
                    'sign_left' => [24, 172, 62, 7.5, 'jetbrains', self::SOFT, 'left', 'u'],
                    'sign_right' => [100, 172, 62, 7.5, 'jetbrains', self::SOFT, 'left', 'u'],
                    'verify' => [183, 177, 100, 6.5, 'jetbrains', self::SOFT, 'right', ''],
                ],
                'extras' => [
                    ['{{ symposium.full_name }} · {{ symposium.dates }}', 24, 196.5, 170, 8, 'jetbrains', '#f4f2ec', 'left', 'u'],
                    ['Issued {{ issued.date }}', 183, 196.5, 100, 8, 'jetbrains', '#f4f2ec', 'right', 'u'],
                ],
            ],
            'navy-gold' => [
                'name' => 'Navy & Gold',
                'description' => 'Angled navy corners with gold edging and a script name.',
                'key' => '#14274e', 'accent' => null, 'paper' => '#fdfcf8',
                'qr' => [135.5, 147, 26],
                'slots' => [
                    'college' => [68.5, 23, 160, 11, 'cinzel', 'key', 'center', 'bu'],
                    'symposium' => [68.5, 30, 160, 9, 'instrument', self::GOLD, 'center', 'u'],
                    'title' => [48.5, 39, 200, 40, 'cinzel', 'key', 'center', 'bu'],
                    'subtitle' => [48.5, 60.5, 200, 14, 'cinzel', self::GOLD, 'center', 'u'],
                    'presented' => [48.5, 74, 200, 10.5, 'instrument', self::GREY, 'center', ''],
                    'name' => [48.5, 84, 200, 42, 'script', 'key', 'center', ''],
                    'body' => [58.5, 118, 180, 12, 'instrument', self::GREY, 'center', ''],
                    'sign_left' => [65, 172, 54, 8.5, 'instrument', self::GREY, 'center', ''],
                    'sign_right' => [178, 172, 54, 8.5, 'instrument', self::GREY, 'center', ''],
                    'verify' => [113.5, 174, 70, 6.5, 'jetbrains', self::GREY, 'center', ''],
                ],
            ],
            'heritage' => [
                'name' => 'Heritage Border',
                'description' => 'Cream paper, a gold frame with corner medallions, traditional serif type.',
                'key' => null, 'accent' => null, 'paper' => '#fbf6e9',
                'qr' => [135.5, 147, 26],
                'slots' => [
                    'college' => [48.5, 23, 200, 12, 'playfair', '#2b2620', 'center', 'b'],
                    'symposium' => [48.5, 30.5, 200, 12, 'cormorant', self::GOLD, 'center', 'i'],
                    'title' => [48.5, 39, 200, 38, 'playfair', '#2b2620', 'center', 'b'],
                    'subtitle' => [48.5, 58.5, 200, 16, 'playfair', self::GOLD, 'center', 'i'],
                    'presented' => [48.5, 81, 200, 14, 'cormorant', '#5b5348', 'center', 'i'],
                    'name' => [48.5, 89, 200, 36, 'playfair', '#2b2620', 'center', 'bi'],
                    'body' => [58.5, 113, 180, 15, 'cormorant', '#3f3a33', 'center', ''],
                    'sign_left' => [42, 172, 58, 11, 'cormorant', '#3f3a33', 'center', ''],
                    'sign_right' => [197, 172, 58, 11, 'cormorant', '#3f3a33', 'center', ''],
                    'verify' => [113.5, 174, 70, 6.5, 'jetbrains', '#5b5348', 'center', ''],
                ],
            ],
            'emerald' => [
                'name' => 'Emerald Wave',
                'description' => 'Clean white page with green waves and a fine gold curve.',
                'key' => '#0f6b4f', 'accent' => null, 'paper' => '#ffffff',
                'qr' => [135.5, 147, 26],
                'slots' => [
                    'college' => [73.5, 22, 150, 11, 'grotesk', 'key', 'center', 'bu'],
                    'symposium' => [73.5, 29, 150, 9, 'instrument', self::GREY, 'center', ''],
                    'title' => [73.5, 38, 150, 40, 'playfair', '#111827', 'center', 'b'],
                    'subtitle' => [73.5, 60, 150, 13, 'instrument', 'key', 'center', 'bu'],
                    'presented' => [48.5, 77, 200, 10.5, 'instrument', self::GREY, 'center', ''],
                    'name' => [48.5, 85, 200, 36, 'playfair', 'key', 'center', 'bi'],
                    'body' => [58.5, 117, 180, 12, 'instrument', self::GREY, 'center', ''],
                    'sign_left' => [62, 172, 56, 8.5, 'instrument', self::GREY, 'center', ''],
                    'sign_right' => [179, 172, 56, 8.5, 'instrument', self::GREY, 'center', ''],
                    'verify' => [113.5, 174, 70, 6.5, 'jetbrains', self::GREY, 'center', ''],
                ],
            ],
            'geometric' => [
                'name' => 'Geometric',
                'description' => 'Triangle mosaic corners on cream, with bold modern lettering.',
                'key' => '#1d4e89', 'accent' => null, 'paper' => '#faf7f0',
                'qr' => [135.5, 147, 26],
                'slots' => [
                    'college' => [73.5, 24, 150, 10, 'grotesk', 'key', 'center', 'bu'],
                    'symposium' => [73.5, 30.5, 150, 9, 'instrument', self::GREY, 'center', ''],
                    'title' => [63.5, 38, 170, 42, 'grotesk', self::INK, 'center', 'b'],
                    'subtitle' => [63.5, 60.5, 170, 13, 'grotesk', 'key', 'center', 'bu'],
                    'presented' => [48.5, 85, 200, 10.5, 'instrument', self::GREY, 'center', ''],
                    'name' => [48.5, 92, 200, 32, 'grotesk', 'key', 'center', 'b'],
                    'body' => [58.5, 113, 180, 12, 'instrument', self::GREY, 'center', ''],
                    'sign_left' => [62, 172, 56, 8.5, 'instrument', self::GREY, 'center', ''],
                    'sign_right' => [179, 172, 56, 8.5, 'instrument', self::GREY, 'center', ''],
                    'verify' => [113.5, 174, 70, 6.5, 'jetbrains', self::GREY, 'center', ''],
                ],
            ],
            'midnight' => [
                'name' => 'Midnight',
                'description' => 'A dark header with gold detail and a seal, over warm paper.',
                'key' => null, 'accent' => null, 'paper' => '#f4f2ec',
                'qr' => [249, 145, 28],
                'slots' => [
                    'college' => [26.5, 14.9, 190, 8, 'jetbrains', '#c8a24a', 'left', 'u'],
                    'title' => [20, 23, 200, 44, 'playfair', '#f4f2ec', 'left', 'b'],
                    'subtitle' => [20, 46, 200, 20, 'playfair', '#c8a24a', 'left', 'i'],
                    'presented' => [20, 89, 200, 8, 'jetbrains', self::SOFT, 'left', 'u'],
                    'name' => [20, 95, 215, 32, 'playfair', self::INK, 'left', 'b'],
                    'body' => [20, 116, 205, 12.5, 'instrument', self::SOFT, 'left', ''],
                    'sign_left' => [20, 172, 58, 7.5, 'jetbrains', self::SOFT, 'left', 'u'],
                    'sign_right' => [94, 172, 58, 7.5, 'jetbrains', self::SOFT, 'left', 'u'],
                    'verify' => [177, 175.5, 100, 6.5, 'jetbrains', self::SOFT, 'right', ''],
                ],
                'extras' => [
                    ['{{ symposium.full_name }} · {{ symposium.dates }}', 20, 198.5, 170, 7.5, 'jetbrains', self::SOFT, 'left', 'u'],
                    ['Issued {{ issued.date }}', 177, 198.5, 100, 7.5, 'jetbrains', self::SOFT, 'right', 'u'],
                ],
            ],
            'ribbon' => [
                'name' => 'Ribbon & Seal',
                'description' => 'A burgundy ribbon with a gold seal beside left-aligned text.',
                'key' => '#7a1f2b', 'accent' => null, 'paper' => '#fbf8f1',
                'qr' => [251, 145, 26],
                'slots' => [
                    'college' => [72, 21, 205, 11, 'cinzel', 'key', 'left', 'b'],
                    'symposium' => [72, 28, 205, 9.5, 'instrument', self::GREY, 'left', ''],
                    'title' => [72, 37, 205, 40, 'cinzel', '#2b2620', 'left', 'b'],
                    'subtitle' => [72, 56, 205, 20, 'cormorant', 'key', 'left', 'i'],
                    'presented' => [72, 79, 205, 14, 'cormorant', '#5b5348', 'left', 'i'],
                    'name' => [72, 86, 205, 40, 'script', 'key', 'left', ''],
                    'body' => [72, 112, 190, 15, 'cormorant', '#3f3a33', 'left', ''],
                    'sign_left' => [72, 172, 58, 11, 'cormorant', '#3f3a33', 'center', ''],
                    'sign_right' => [146, 172, 58, 11, 'cormorant', '#3f3a33', 'center', ''],
                    'verify' => [177, 173, 100, 6.5, 'jetbrains', '#5b5348', 'right', ''],
                ],
            ],
            'minimal' => [
                'name' => 'Minimal',
                'description' => 'White space, corner brackets and one accent colour.',
                'key' => '#0f766e', 'accent' => null, 'paper' => '#ffffff',
                'qr' => [135.5, 147, 26],
                'slots' => [
                    'college' => [48.5, 30, 200, 10, 'instrument', self::INK, 'center', 'bu'],
                    'symposium' => [48.5, 36.5, 200, 9, 'instrument', self::GREY, 'center', ''],
                    'title' => [48.5, 43, 200, 44, 'cormorant', self::INK, 'center', 'b'],
                    'subtitle' => [48.5, 65, 200, 11, 'instrument', 'key', 'center', 'bu'],
                    'presented' => [48.5, 80, 200, 10.5, 'instrument', self::GREY, 'center', ''],
                    'name' => [48.5, 87, 200, 40, 'cormorant', 'key', 'center', 'bi'],
                    'body' => [58.5, 118, 180, 12, 'instrument', self::GREY, 'center', ''],
                    'sign_left' => [62, 172, 56, 8.5, 'instrument', self::GREY, 'center', ''],
                    'sign_right' => [179, 172, 56, 8.5, 'instrument', self::GREY, 'center', ''],
                    'verify' => [113.5, 174, 70, 6.5, 'jetbrains', self::GREY, 'center', ''],
                ],
            ],
        ];
    }

    public function has(?string $key): bool
    {
        return is_string($key) && isset($this->all()[$key]);
    }

    /**
     * Whether the design has a key colour that can follow the brand colour.
     */
    public function isRecolourable(string $key): bool
    {
        return ($this->all()[$key]['key'] ?? null) !== null;
    }

    /**
     * Text fields for a design, worded for the certificate type.
     *
     * @return list<array<string, mixed>>
     */
    public function fields(string $key, CertificateType $type, bool $brandColours = false, bool $signatureLabels = true): array
    {
        $preset = $this->preset($key);
        [$subtitle, $sentence] = self::WORDING[$type->value];
        $signatories = collect($this->symposium->certificate_signatories)->map(fn ($label): string => trim((string) $label))->filter()->values();

        $content = [
            'college' => '{{ college.name }}',
            'symposium' => '{{ symposium.full_name }}',
            'title' => 'Certificate',
            'subtitle' => $subtitle,
            'presented' => 'This certificate is proudly presented to',
            'name' => '{{ recipient.name }}',
            'body' => $sentence,
            'sign_left' => $signatories->get(0, 'Event Coordinator'),
            'sign_right' => $signatories->count() > 1 ? ($signatories->last() ?? 'Principal') : 'Principal',
            'verify' => 'Verify: {{ certificate.code }}',
        ];

        $fields = [];

        foreach ($preset['slots'] as $slot => $definition) {
            if (! $signatureLabels && in_array($slot, ['sign_left', 'sign_right'], true)) {
                continue;
            }

            $fields[] = $this->field($content[$slot], $definition, $preset, $brandColours);
        }

        foreach ($preset['extras'] ?? [] as [$text, $x, $y, $width, $size, $font, $colour, $align, $style]) {
            $fields[] = $this->field($text, [$x, $y, $width, $size, $font, $colour, $align, $style], $preset, $brandColours);
        }

        return $fields;
    }

    /**
     * @return array{enabled: bool, x_mm: float|int, y_mm: float|int, size_mm: float|int}
     */
    public function qr(string $key): array
    {
        [$x, $y, $size] = $this->preset($key)['qr'];

        return ['enabled' => true, 'x_mm' => $x, 'y_mm' => $y, 'size_mm' => $size];
    }

    /**
     * The background as PNG bytes, optionally with the key colour swapped for the brand colours.
     */
    public function background(string $key, bool $brandColours = false, bool $thumbnail = false): string
    {
        $preset = $this->preset($key);
        $png = (string) file_get_contents(resource_path(self::DIRECTORY.'/'.$key.($thumbnail ? '-thumb' : '').'.png'));

        if (! $brandColours || ! function_exists('imagecreatefromstring')) {
            return $png;
        }

        $swaps = array_filter([
            $preset['key'] ? [$preset['key'], $this->brandColour('key')] : null,
            $preset['accent'] ? [$preset['accent'], $this->brandColour('accent')] : null,
        ]);

        $image = $swaps === [] ? false : @imagecreatefromstring($png);

        if ($image === false || imageistruecolor($image)) {
            return $png;
        }

        $paper = $this->rgb($preset['paper']);

        for ($index = 0, $total = imagecolorstotal($image); $index < $total; $index++) {
            $colour = imagecolorsforindex($image, $index);
            $current = [$colour['red'], $colour['green'], $colour['blue']];

            foreach ($swaps as [$from, $to]) {
                if (($swapped = $this->swap($current, $paper, $this->rgb($from), $this->rgb($to))) !== null) {
                    imagecolorset($image, $index, ...$swapped);

                    break;
                }
            }
        }

        ob_start();
        imagepng($image, null, 9);

        return (string) ob_get_clean();
    }

    /**
     * Turn a gallery design into an editable template (its background is copied to the public disk).
     *
     * @param  array<string, mixed>  $attributes
     */
    public function createTemplate(string $key, CertificateType $type, bool $brandColours = false, array $attributes = []): CertificateTemplate
    {
        $preset = $this->preset($key);
        $path = 'certificates/backgrounds/'.Str::random(40).'.png';

        Storage::disk('public')->put($path, $this->background($key, $brandColours), 'public');

        $signatures = $this->signatureSlots($key, $brandColours);

        return CertificateTemplate::query()->create([
            'name' => $preset['name'].' — '.$type->getLabel(),
            'type' => $type,
            'orientation' => 'landscape',
            'background' => $path,
            'fields' => $this->fields($key, $type, $brandColours, signatureLabels: $signatures === []),
            'signatures' => $signatures,
            'qr' => $this->qr($key),
            'is_default' => false,
            'is_active' => true,
            ...$attributes,
        ]);
    }

    /**
     * Signature slots where the design prints its signature labels, bound to the first two signatories
     * chosen for certificates in Settings → Signatures (none when no signatories are set up).
     *
     * @return list<array<string, mixed>>
     */
    public function signatureSlots(string $key, bool $brandColours = false): array
    {
        $preset = $this->preset($key);
        $ids = array_slice(app(SignatureImages::class)->configuredIds('certificate'), 0, 2);
        $slots = [];

        foreach (['sign_left', 'sign_right'] as $i => $slot) {
            if (! isset($ids[$i], $preset['slots'][$slot])) {
                continue;
            }

            $label = $this->field('', $preset['slots'][$slot], $preset, $brandColours);

            $slots[] = [
                'signatory_id' => $ids[$i],
                'x_mm' => $label['x_mm'],
                'y_mm' => max(0, $label['y_mm'] - 17),
                'width_mm' => $label['width_mm'],
                'height_mm' => 15,
                'size_pt' => $label['size_pt'],
                'font' => $label['font'],
                'color' => $label['color'],
                'align' => $label['align'],
                'show_name' => true,
                'show_designation' => true,
                'show_line' => true,
            ];
        }

        return $slots;
    }

    /**
     * @return array{name: string, description: string, key: ?string, accent: ?string, paper: string, qr: array{0: float|int, 1: float|int, 2: float|int}, slots: array<string, SlotDefinition>, extras?: list<ExtraDefinition>}
     */
    private function preset(string $key): array
    {
        return $this->all()[$key] ?? throw new InvalidArgumentException("Unknown certificate design [{$key}].");
    }

    /**
     * @param  SlotDefinition  $definition
     * @param  array{key: ?string, accent: ?string}  $preset
     * @return PresetField
     */
    private function field(string $content, array $definition, array $preset, bool $brandColours): array
    {
        [$x, $y, $width, $size, $font, $colour, $align, $style] = $definition;

        if (in_array($colour, ['key', 'accent'], true)) {
            $colour = $brandColours ? $this->readable($this->brandColour($colour)) : ($preset[$colour] ?? self::INK);
        }

        return [
            'content' => $content, 'x_mm' => $x, 'y_mm' => $y, 'width_mm' => $width, 'font' => $font, 'size_pt' => $size,
            'bold' => str_contains($style, 'b'), 'italic' => str_contains($style, 'i'), 'color' => $colour,
            'align' => $align, 'uppercase' => str_contains($style, 'u'),
        ];
    }

    /**
     * @param  'key'|'accent'  $which
     */
    private function brandColour(string $which): string
    {
        $colour = $which === 'accent'
            ? Branding::color($this->branding->accent_color, '#f59e0b')
            : Branding::color($this->branding->primary_color, '#4f46e5');

        return preg_match('/^#[0-9a-fA-F]{6}$/', $colour) === 1 ? strtolower($colour) : ($which === 'accent' ? '#f59e0b' : '#4f46e5');
    }

    /**
     * A colour from the palette that is a blend of the paper and the key colour (flat areas and
     * their anti-aliased edges) becomes the same blend of the paper and the new colour.
     *
     * @param  array{0: int, 1: int, 2: int}  $colour
     * @param  array{0: int, 1: int, 2: int}  $paper
     * @param  array{0: int, 1: int, 2: int}  $from
     * @param  array{0: int, 1: int, 2: int}  $to
     * @return array{0: int<0, 255>, 1: int<0, 255>, 2: int<0, 255>}|null
     */
    private function swap(array $colour, array $paper, array $from, array $to): ?array
    {
        $axis = [$from[0] - $paper[0], $from[1] - $paper[1], $from[2] - $paper[2]];
        $offset = [$colour[0] - $paper[0], $colour[1] - $paper[1], $colour[2] - $paper[2]];
        $length = $axis[0] ** 2 + $axis[1] ** 2 + $axis[2] ** 2;

        if ($length === 0) {
            return null;
        }

        $amount = ($offset[0] * $axis[0] + $offset[1] * $axis[1] + $offset[2] * $axis[2]) / $length;
        $distance = sqrt(($offset[0] - $amount * $axis[0]) ** 2 + ($offset[1] - $amount * $axis[1]) ** 2 + ($offset[2] - $amount * $axis[2]) ** 2);

        if ($amount < 0.04 || $amount > 1.06 || $distance > 12) {
            return null;
        }

        $amount = min(1, $amount);

        $blend = fn (int $channel): int => max(0, min(255, (int) round($paper[$channel] + $amount * ($to[$channel] - $paper[$channel]))));

        return [$blend(0), $blend(1), $blend(2)];
    }

    /**
     * Darken light brand colours so text in them stays legible on a pale page.
     */
    private function readable(string $hex): string
    {
        [$r, $g, $b] = $this->rgb($hex);
        $luminance = (0.2126 * $r + 0.7152 * $g + 0.0722 * $b) / 255;

        if ($luminance <= 0.5) {
            return $hex;
        }

        $factor = 0.5 / $luminance;

        return sprintf('#%02x%02x%02x', (int) round($r * $factor), (int) round($g * $factor), (int) round($b * $factor));
    }

    /**
     * @return array{0: int, 1: int, 2: int}
     */
    private function rgb(string $hex): array
    {
        return [intval(substr($hex, 1, 2), 16), intval(substr($hex, 3, 2), 16), intval(substr($hex, 5, 2), 16)];
    }
}
