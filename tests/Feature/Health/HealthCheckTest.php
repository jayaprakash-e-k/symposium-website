<?php

namespace Tests\Feature\Health;

use App\Filament\Pages\System;
use App\Filament\Widgets\SystemHealthWidget;
use App\Models\User;
use App\Services\Health\HealthCheck;
use App\Services\Health\HealthChecker;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;
use Tests\TestCase;

class HealthCheckTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        HealthChecker::recordSchedulerHeartbeat();
        config(['mail.default' => 'smtp', 'mail.from.address' => 'symposium@example.com']);
    }

    public function test_anonymous_requests_get_only_the_overall_status(): void
    {
        $response = $this->getJson('/health')->assertOk()->assertHeader('Cache-Control', 'no-store, private');

        // CI has no public/storage link, so "degraded" is possible there; never any details.
        $this->assertContains($response->json('status'), ['ok', 'degraded']);
        $this->assertSame(['status'], array_keys((array) $response->json()));
    }

    public function test_the_token_or_the_permission_unlocks_the_checks(): void
    {
        config(['symposium.health_token' => 'secret-token']);

        $this->getJson('/health?token=wrong')->assertJsonMissingPath('checks');

        $this->getJson('/health?token=secret-token')
            ->assertOk()
            ->assertJsonStructure(['checked_at', 'checks' => [['key', 'label', 'status', 'message', 'meta']]])
            ->assertJsonFragment(['key' => 'database', 'status' => 'ok']);

        $this->actingAs(User::factory()->admin()->create())->getJson('/health')->assertJsonStructure(['checks']);

        $coordinator = User::factory()->create();
        $coordinator->assignRole('coordinator');
        $this->actingAs($coordinator)->getJson('/health')->assertJsonMissingPath('checks');
    }

    public function test_a_failing_database_reports_down_with_503(): void
    {
        config(['database.connections.broken' => ['driver' => 'mysql', 'host' => '127.0.0.1', 'port' => 1, 'database' => 'x', 'username' => 'x', 'password' => 'x']]);

        $check = app(HealthChecker::class)->database('broken');
        $this->assertSame('failed', $check->status);
        $this->assertSame('down', HealthChecker::overall([$check]));
    }

    public function test_down_status_returns_503(): void
    {
        $this->mock(HealthChecker::class, function ($mock): void {
            $mock->shouldReceive('run')->andReturn([HealthCheck::failed('database', 'Database', 'Cannot connect.')]);
        });

        $this->getJson('/health')->assertStatus(503)->assertExactJson(['status' => 'down']);
    }

    public function test_scheduler_heartbeat_unknown_stale_and_fresh(): void
    {
        $checker = app(HealthChecker::class);

        Cache::forget(HealthChecker::SCHEDULER_KEY);
        $this->assertSame('warning', $checker->scheduler()->status);

        Cache::forever(HealthChecker::SCHEDULER_KEY, CarbonImmutable::now()->subMinutes(10)->toIso8601String());
        $this->assertSame('warning', $checker->scheduler()->status);
        $this->assertSame('degraded', HealthChecker::overall([$checker->scheduler()]));

        HealthChecker::recordSchedulerHeartbeat();
        $this->assertSame('ok', $checker->scheduler()->status);
    }

    public function test_the_endpoint_is_rate_limited(): void
    {
        for ($i = 0; $i < 30; $i++) {
            $this->getJson('/health')->assertOk();
        }

        $this->getJson('/health')->assertTooManyRequests();
    }

    public function test_dashboard_widget_and_system_section_need_the_permission(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $this->assertTrue(SystemHealthWidget::canView());
        Livewire::test(SystemHealthWidget::class)->assertSee('System health');

        $super = User::factory()->superAdmin()->create();
        $this->actingAs($super);
        Livewire::test(System::class)->assertSee('Health')->assertSee('The same checks uptime monitors see at /health.');

        $coordinator = User::factory()->create();
        $coordinator->assignRole('coordinator');
        $this->actingAs($coordinator);
        $this->assertFalse(SystemHealthWidget::canView());
    }
}
