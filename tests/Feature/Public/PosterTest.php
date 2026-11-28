<?php

namespace Tests\Feature\Public;

use App\Jobs\GeneratePosterJob;
use App\Models\Event;
use App\Services\Poster\PosterData;
use App\Services\Poster\PosterGenerator;
use App\Settings\ContentSettings;
use App\Settings\SymposiumSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PosterTest extends TestCase
{
    use RefreshDatabase;

    private ?string $fakeBrowserDir = null;

    protected function tearDown(): void
    {
        if ($this->fakeBrowserDir !== null) {
            array_map('unlink', glob($this->fakeBrowserDir.'/*') ?: []);
            rmdir($this->fakeBrowserDir);
        }

        parent::tearDown();
    }

    /**
     * A stand-in for Chromium: writes a small PNG to the --screenshot= path it is given.
     */
    private function useFakeBrowser(): void
    {
        $this->fakeBrowserDir = sys_get_temp_dir().'/poster-browser-'.uniqid();
        mkdir($this->fakeBrowserDir);

        $image = imagecreatetruecolor(20, 25);
        imagefill($image, 0, 0, imagecolorallocate($image, 244, 242, 236));
        imagepng($image, $this->fakeBrowserDir.'/fixture.png');

        $script = $this->fakeBrowserDir.'/chromium';
        file_put_contents($script, "#!/bin/sh\nfor arg in \"\$@\"; do case \"\$arg\" in --screenshot=*) cp \"{$this->fakeBrowserDir}/fixture.png\" \"\${arg#--screenshot=}\";; esac; done\n");
        chmod($script, 0755);

        config(['symposium.poster_browser' => $script]);
    }

    public function test_poster_page_shows_the_symposium_details(): void
    {
        $this->settings(SymposiumSettings::class, ['name' => 'QUANTA', 'edition' => '2K27', 'venue' => 'Main Hall']);
        Event::factory()->create(['name' => 'Robo Race', 'is_published' => true]);
        Event::factory()->create(['name' => 'Hidden Draft', 'is_published' => false]);

        $this->get('/poster')
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex')
            ->assertSee('QUANTA')
            ->assertSee('2K27')
            ->assertSee('Main Hall')
            ->assertSee('Robo Race')
            ->assertDontSee('Hidden Draft')
            ->assertSee('data:image/svg+xml;base64,', false);
    }

    public function test_long_names_get_a_smaller_display_size(): void
    {
        $data = app(PosterData::class);

        $this->assertSame(236, $data->nameSize('ZEN'));
        $this->assertLessThan(200, $data->nameSize('INNOVATECHFEST'));
        $this->assertSame(96, $data->nameSize(str_repeat('X', 40)));
    }

    public function test_generate_stores_webp_and_png_and_skips_unchanged_content(): void
    {
        Storage::fake('public');
        $this->useFakeBrowser();
        $generator = app(PosterGenerator::class);

        $path = $generator->generate();

        $this->assertMatchesRegularExpression('#^posters/poster-[0-9a-f]{16}\.webp$#', $path);
        Storage::disk('public')->assertExists([$path, PosterGenerator::pngPath($path)]);
        $this->assertSame($path, app(SymposiumSettings::class)->refresh()->generated_poster);
        $this->assertNull($generator->generate(), 'Unchanged content is not re-rendered.');

        $this->settings(SymposiumSettings::class, ['tagline' => 'Something new']);
        $newPath = app(PosterGenerator::class)->generate();

        $this->assertNotSame($path, $newPath);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_command_fails_cleanly_without_a_browser(): void
    {
        $this->artisan('poster:generate')->assertFailed();
    }

    public function test_content_changes_request_a_new_poster_only_when_a_browser_exists(): void
    {
        Bus::fake([GeneratePosterJob::class]);

        $this->settings(ContentSettings::class, ['hero_heading' => 'No browser']);
        Bus::assertNothingDispatched();

        $this->useFakeBrowser();
        $this->settings(ContentSettings::class, ['hero_heading' => 'With browser']);
        Bus::assertDispatchedAfterResponse(GeneratePosterJob::class);
    }

    public function test_landing_page_shows_the_generated_poster_with_a_full_screen_viewer(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('posters/poster-abc.webp', 'x');
        $this->settings(SymposiumSettings::class, ['generated_poster' => 'posters/poster-abc.webp', 'poster' => null]);

        $this->get('/')
            ->assertOk()
            ->assertSee('data-lightbox="poster-viewer"', false)
            ->assertSee('id="poster-viewer"', false)
            ->assertSee('posters/poster-abc.webp')
            ->assertSee('posters/poster-abc.png');
    }

    public function test_an_uploaded_poster_takes_precedence(): void
    {
        $this->settings(SymposiumSettings::class, ['generated_poster' => 'posters/poster-abc.webp', 'poster' => 'branding/uploaded.jpg']);

        $this->assertSame('branding/uploaded.jpg', app(SymposiumSettings::class)->posterPath());
        $this->get('/')->assertOk()->assertSee('branding/uploaded.jpg')->assertDontSee('posters/poster-abc.webp');
    }
}
