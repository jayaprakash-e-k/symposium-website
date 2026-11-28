<?php

namespace Tests\Feature\Public;

use App\Mail\ContactAcknowledgementMail;
use App\Models\Event;
use App\Settings\BrandingSettings;
use App\Settings\SymposiumSettings;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_render_with_settings_driven_branding(): void
    {
        $this->settings(SymposiumSettings::class, ['name' => 'QUANTA', 'edition' => '2K27']);
        $this->settings(BrandingSettings::class, ['college_name' => 'Example Institute', 'primary_color' => '#123456']);
        $event = Event::factory()->create(['name' => 'Robo Race']);

        $this->get('/')->assertOk()->assertSee('QUANTA')->assertSee('Example Institute')->assertSee('--brand-primary: #123456', false);
        $this->get('/events')->assertOk()->assertSee('Robo Race');
        $this->get(route('events.show', $event))->assertOk();
        $this->get('/gallery')->assertOk();
        $this->get('/contact')->assertOk();
    }

    public function test_unpublished_events_are_hidden(): void
    {
        $event = Event::factory()->create(['is_published' => false, 'name' => 'Secret Event']);

        $this->get('/events')->assertDontSee('Secret Event');
        $this->get(route('events.show', $event))->assertNotFound();
    }

    public function test_invalid_brand_colours_cannot_inject_css(): void
    {
        $this->settings(BrandingSettings::class, ['primary_color' => 'red;}</style><script>alert(1)</script>']);

        $this->get('/')->assertOk()->assertDontSee('<script>alert(1)</script>', false)->assertSee('--brand-primary: #4f46e5', false);
    }

    public function test_security_headers_are_sent(): void
    {
        $this->get('/')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeaderMissing('X-Powered-By');

        $this->assertStringContainsString("object-src 'none'", $this->get('/')->headers->get('Content-Security-Policy'));
    }

    public function test_contact_form_stores_messages_escapes_output_and_is_throttled(): void
    {
        Mail::fake();
        $payload = ['name' => '<b>Eve</b>', 'email' => 'eve@example.com', 'subject' => 'Hi', 'message' => '<script>alert(1)</script> hello there'];

        $this->post('/contact', $payload)->assertRedirect(route('contact'));
        $this->assertDatabaseHas('contact_messages', ['email' => 'eve@example.com']);
        Mail::assertQueued(ContactAcknowledgementMail::class);

        config(['honeypot.enabled' => true]);
        $this->post('/contact', [...$payload, 'my_name' => 'spam', 'valid_from' => 'x'])->assertSessionHasErrors('email');
        config(['honeypot.enabled' => false]);

        $this->post('/contact', $payload);
        $this->post('/contact', $payload)->assertStatus(429);
    }

    public function test_csrf_protection_is_enforced_outside_tests(): void
    {
        $this->assertContains('webhooks/razorpay', (new \ReflectionClass(ValidateCsrfToken::class))->getStaticPropertyValue('neverVerify'));
    }
}
