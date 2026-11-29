<?php

namespace Tests\Feature\Pwa;

use App\Models\Event;
use App\Models\Participant;
use App\Models\User;
use App\Services\EventRegistrationService;
use App\Services\Pwa\PwaIcons;
use App\Settings\BrandingSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ParticipantAppTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A request as nginx passes it when the app lives in /symposium-website.
     */
    private function subPath(string $path): TestResponse
    {
        return $this->withServerVariables([
            'SCRIPT_NAME' => '/symposium-website/index.php',
            'SCRIPT_FILENAME' => public_path('index.php'),
        ])->get('http://localhost/symposium-website'.$path);
    }

    public function test_manifest_points_inside_the_app_base_path(): void
    {
        Storage::fake('public');

        $response = $this->subPath('/manifest.webmanifest')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/manifest+json');

        $manifest = $response->json();
        $this->assertSame('http://localhost/symposium-website/', $manifest['scope']);
        $this->assertSame('http://localhost/symposium-website/dashboard?source=pwa', $manifest['start_url']);
        $this->assertSame('standalone', $manifest['display']);
        $this->assertCount(3, $manifest['icons']);
        $this->assertContains('maskable', array_column($manifest['icons'], 'purpose'));

        foreach (PwaIcons::ICONS as $name => $spec) {
            $path = app(PwaIcons::class)->path($name);
            Storage::disk('public')->assertExists($path);
            $this->assertSame($spec['size'], getimagesize(Storage::disk('public')->path($path))[0] ?? null);
        }
    }

    public function test_icons_are_regenerated_when_the_branding_changes(): void
    {
        Storage::fake('public');
        $icons = app(PwaIcons::class);
        $icons->ensure();
        $before = $icons->path('icon-192');

        $this->settings(BrandingSettings::class, ['primary_color' => '#b91c1c']);
        $icons = app(PwaIcons::class);
        $icons->ensure();

        $this->assertNotSame($before, $icons->path('icon-192'));
        Storage::disk('public')->assertMissing($before);
        Storage::disk('public')->assertExists($icons->path('icon-192'));
    }

    public function test_service_worker_is_scoped_to_the_base_path_and_never_caches_private_areas(): void
    {
        $js = $this->subPath('/sw.js')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/javascript; charset=utf-8')
            ->assertHeader('Service-Worker-Allowed', '/symposium-website/')
            ->getContent();

        $this->assertStringContainsString('const BASE = "\/symposium-website";', (string) $js);
        foreach (["'/admin'", "'/livewire'", "'/login'", "'/payments'", "'/webhooks'", "'/two-factor-challenge'"] as $excluded) {
            $this->assertStringContainsString($excluded, (string) $js);
        }
        $this->assertStringContainsString('no-store', (string) $js);
        $this->assertStringContainsString("path === '/logout'", (string) $js);
    }

    public function test_offline_page_renders(): void
    {
        $this->get('/offline')->assertOk()->assertSee('No connection right now.')->assertSee(route('pass.card'));
    }

    public function test_pass_card_shows_the_signed_in_participants_pass_only(): void
    {
        $participant = Participant::factory()->create();
        $event = Event::factory()->create(['name' => 'Robo Race']);
        app(EventRegistrationService::class)->register($participant, $event, byStaff: true);
        $other = Participant::factory()->create();

        $this->get(route('pass.card'))->assertRedirect(route('login'));

        $this->actingAs($participant->user)
            ->get(route('pass.card'))
            ->assertOk()
            ->assertSee($participant->code)
            ->assertSee($participant->user->name)
            ->assertSee('Robo Race')
            ->assertSee('<svg', false)
            ->assertDontSee($other->code);

        $this->actingAs(User::factory()->admin()->create())->get(route('pass.card'))->assertRedirect();
    }

    public function test_manifest_link_is_on_site_pages_but_not_in_the_admin_panel(): void
    {
        $this->get('/')->assertOk()->assertSee('rel="manifest"', false)->assertSee('name="sw-url"', false);

        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin')
            ->assertOk()
            ->assertDontSee('rel="manifest"', false);
    }
}
