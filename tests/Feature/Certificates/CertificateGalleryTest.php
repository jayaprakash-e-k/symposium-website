<?php

namespace Tests\Feature\Certificates;

use App\Enums\CertificateType;
use App\Filament\Resources\CertificateTemplates\CertificateTemplateResource;
use App\Filament\Resources\CertificateTemplates\Pages\ListCertificateTemplates;
use App\Models\CertificateTemplate;
use App\Models\User;
use App\Services\Certificates\CertificateFonts;
use App\Services\Certificates\CertificatePresets;
use App\Services\Certificates\CertificateRenderer;
use App\Services\Certificates\CertificateVariables;
use App\Settings\BrandingSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CertificateGalleryTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{0: string}>
     */
    public static function designs(): array
    {
        return collect(['editorial', 'navy-gold', 'heritage', 'emerald', 'geometric', 'midnight', 'ribbon', 'minimal'])
            ->mapWithKeys(fn (string $key): array => [$key => [$key]])
            ->all();
    }

    public function test_every_design_in_the_gallery_has_its_images_and_a_valid_layout(): void
    {
        $presets = app(CertificatePresets::class);
        $variables = app(CertificateVariables::class);

        $this->assertSame(array_keys(self::designs()), array_keys($presets->all()));

        foreach (array_keys($presets->all()) as $key) {
            $this->assertFileExists(resource_path("certificate-presets/{$key}.png"));
            $this->assertFileExists(resource_path("certificate-presets/{$key}-thumb.png"));

            foreach (CertificateType::cases() as $type) {
                foreach ($presets->fields($key, $type) as $field) {
                    $this->assertSame([], $variables->unknown($field['content']), "{$key}: {$field['content']}");
                    $this->assertArrayHasKey($field['font'], CertificateFonts::FONTS);
                    $this->assertMatchesRegularExpression('/^#[0-9a-f]{6}$/', $field['color']);
                    $this->assertLessThanOrEqual(297, $field['x_mm'] + $field['width_mm']);
                }
            }
        }
    }

    #[DataProvider('designs')]
    public function test_a_design_becomes_an_editable_template_that_renders(string $key): void
    {
        Storage::fake('public');

        $template = app(CertificatePresets::class)->createTemplate($key, CertificateType::Winner, brandColours: true);

        Storage::disk('public')->assertExists($template->background);
        $this->assertSame(CertificateType::Winner, $template->type);
        $this->assertTrue($template->qr['enabled']);
        $this->assertStringContainsString('{{ position }}', collect($template->fields)->pluck('content')->implode(' '));
        $this->assertStringStartsWith('%PDF', app(CertificateRenderer::class)->preview($template)->output());
    }

    public function test_brand_colours_replace_the_key_colour_of_a_design(): void
    {
        $branding = app(BrandingSettings::class);
        $branding->primary_color = '#b91c1c';
        $branding->save();

        $presets = app(CertificatePresets::class);
        $original = $presets->background('navy-gold', thumbnail: true);
        $branded = $presets->background('navy-gold', brandColours: true, thumbnail: true);

        $this->assertNotSame($original, $branded);
        $this->assertContains([185, 28, 28], $this->palette($branded));
        $this->assertNotContains([20, 39, 78], $this->palette($branded));
        $this->assertContains([20, 39, 78], $this->palette($original));

        $title = collect($presets->fields('navy-gold', CertificateType::Participation, brandColours: true))->firstWhere('content', 'Certificate');
        $this->assertSame('#b91c1c', $title['color']);

        // Designs without a key colour are left alone.
        $this->assertSame($presets->background('heritage', thumbnail: true), $presets->background('heritage', brandColours: true, thumbnail: true));
    }

    public function test_admin_creates_a_template_from_the_gallery(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->admin()->create());

        $gallery = Livewire::test(ListCertificateTemplates::class)->mountAction('gallery');

        // Filament renders action modals as a Livewire partial.
        $modal = $gallery->effects['partials']['action-modals'];
        $this->assertStringContainsString('Heritage Border', $modal);
        $this->assertStringContainsString('Asha Kumar', $modal);
        $this->assertStringContainsString('designs/navy-gold/thumbnail?brand=1', $modal);

        $gallery->callMountedAction()->assertHasActionErrors(['preset']);

        $this->assertSame(0, CertificateTemplate::query()->count());

        Livewire::test(ListCertificateTemplates::class)
            ->callAction('gallery', ['preset' => 'navy-gold', 'type' => CertificateType::Merit->value, 'brand_colours' => false, 'is_default' => true])
            ->assertHasNoActionErrors();

        $template = CertificateTemplate::query()->sole();
        $this->assertSame('Navy & Gold — Merit', $template->name);
        $this->assertSame(CertificateType::Merit, $template->type);
        $this->assertTrue($template->is_default);
        Storage::disk('public')->assertExists($template->background);

        $this->get(CertificateTemplateResource::getUrl('edit', ['record' => $template]))->assertOk()->assertSee('Great Vibes');
    }

    public function test_gallery_thumbnails_are_only_served_to_template_managers(): void
    {
        $url = route('certificates.presets.thumbnail', ['preset' => 'editorial', 'brand' => 1]);

        $this->get($url)->assertRedirect();

        $this->actingAs(User::factory()->create());
        $this->get($url)->assertForbidden();

        $this->actingAs(User::factory()->admin()->create());
        $this->get($url)->assertOk()->assertHeader('content-type', 'image/png');
        $this->get(route('certificates.presets.thumbnail', ['preset' => 'nope']))->assertNotFound();
    }

    /**
     * @return list<array{0: int, 1: int, 2: int}>
     */
    private function palette(string $png): array
    {
        $image = imagecreatefromstring($png);
        $colours = [];

        for ($index = 0; $index < imagecolorstotal($image); $index++) {
            $colour = imagecolorsforindex($image, $index);
            $colours[] = [$colour['red'], $colour['green'], $colour['blue']];
        }

        return $colours;
    }
}
