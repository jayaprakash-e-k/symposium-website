<?php

namespace Tests\Feature\Security;

use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HeavyRouteThrottleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_public_poster_page_is_rate_limited_and_cacheable(): void
    {
        $response = $this->get('/poster')->assertOk();
        $this->assertStringContainsString('max-age=300', (string) $response->headers->get('Cache-Control'));

        for ($i = 1; $i < 20; $i++) {
            $this->get('/poster')->assertOk();
        }

        $this->get('/poster')->assertTooManyRequests();
    }

    public function test_certificate_archives_are_limited_without_eating_into_other_downloads(): void
    {
        $admin = User::factory()->admin()->create();
        $event = Event::factory()->create();
        $this->actingAs($admin);

        for ($i = 0; $i < 3; $i++) {
            $this->assertNotSame(429, $this->get(route('certificates.archive', ['event' => $event->id]))->getStatusCode());
        }

        $this->get(route('certificates.archive', ['event' => $event->id]))->assertTooManyRequests();

        // The general download limit (60/min) has its own counter.
        $this->assertNotSame(429, $this->get(route('certificates.presets.thumbnail', ['preset' => 'minimal']))->getStatusCode());
    }
}
