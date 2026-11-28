<?php

namespace Tests\Feature\Admin;

use App\Filament\Pages\System;
use App\Models\Coordinator;
use App\Models\User;
use App\Services\MaintenanceCommands;
use App\Services\UpdateChecker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use InvalidArgumentException;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class SystemPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['symposium.version' => '1.0.0', 'symposium.update_repository' => 'duodev/symposium']);
        Cache::flush();
    }

    private function release(string $tag, string $body = 'Fixes'): void
    {
        Http::fake(['api.github.com/*' => Http::response([
            'tag_name' => $tag, 'name' => 'Release '.$tag, 'published_at' => '2026-12-01T10:00:00Z',
            'html_url' => 'https://github.com/duodev/symposium/releases/tag/'.$tag, 'body' => $body,
        ])]);
    }

    public function test_only_users_with_the_maintenance_permission_can_open_the_page(): void
    {
        $this->release('v1.0.0');

        $this->actingAs(Coordinator::factory()->overall()->create()->user->refresh());
        $this->get('/admin/system')->assertForbidden();

        $this->actingAs(User::factory()->admin()->create()->refresh());
        $this->get('/admin/system')->assertForbidden();

        $this->actingAs(User::factory()->superAdmin()->create()->refresh());
        $this->get('/admin/system')->assertOk()->assertSee('System &amp; updates', false)->assertSee('Clear all caches');
    }

    public function test_environment_reports_folders_the_web_server_cannot_write(): void
    {
        $this->assertSame([], System::unwritableFolders());
        $this->actingAs(User::factory()->superAdmin()->create());

        Livewire::test(System::class)->assertSee('Writable folders')->assertSee('OK');

        $folder = storage_path('framework/sessions');
        $mode = fileperms($folder) & 0777;
        chmod($folder, 0555);

        try {
            clearstatcache();
            $this->assertSame(['storage/framework/sessions'], System::unwritableFolders());
            Livewire::test(System::class)->assertSee('Not writable by the web server: storage/framework/sessions');
        } finally {
            chmod($folder, $mode);
            clearstatcache();
        }
    }

    public function test_newer_release_is_detected_with_safe_notes_and_update_steps(): void
    {
        $this->release('v1.2.0', "## New\n<script>alert(1)</script> [x](javascript:alert(1))");

        $result = app(UpdateChecker::class)->check();

        $this->assertSame('update_available', $result['status']);
        $this->assertSame('v1.2.0', $result['latest']);
        $this->assertStringNotContainsString('<script>', $result['notes_html']);
        $this->assertStringNotContainsString('href="javascript:', $result['notes_html']);
        Http::assertSent(fn ($request) => $request->url() === 'https://api.github.com/repos/duodev/symposium/releases/latest'
            && $request->hasHeader('User-Agent', 'SymposiumApp/1.0.0'));

        $this->actingAs(User::factory()->superAdmin()->create()->refresh());
        $this->get('/admin/system')->assertOk()->assertSee('git fetch --tags &amp;&amp; git checkout v1.2.0', false);
    }

    public function test_same_or_older_release_is_up_to_date(): void
    {
        $this->release('1.0.0');
        $this->assertSame('up_to_date', app(UpdateChecker::class)->check()['status']);

        Cache::flush();
        $this->release('v0.9.0');
        $this->assertSame('up_to_date', app(UpdateChecker::class)->check()['status']);
    }

    public function test_results_are_cached_until_forced(): void
    {
        $this->release('v1.1.0');
        app(UpdateChecker::class)->check();
        app(UpdateChecker::class)->check();
        Http::assertSentCount(1);

        app(UpdateChecker::class)->check(force: true);
        Http::assertSentCount(2);
    }

    public function test_unreachable_and_not_configured(): void
    {
        Http::fake(['api.github.com/*' => fn () => throw new ConnectionException('timeout')]);
        $this->assertSame('unreachable', app(UpdateChecker::class)->check()['status']);

        Cache::flush();
        Http::fake(['api.github.com/*' => Http::response(['message' => 'Not Found'], 404)]);
        $this->assertSame('unreachable', app(UpdateChecker::class)->check(force: true)['status']);

        config(['symposium.update_repository' => null]);
        $this->assertSame('not_configured', app(UpdateChecker::class)->check()['status']);

        config(['symposium.update_repository' => 'evil/repo/../../x']);
        $this->assertSame('not_configured', app(UpdateChecker::class)->check()['status'], 'malformed repository names are ignored');
    }

    public function test_check_now_action_refreshes(): void
    {
        $this->release('v2.0.0');
        $this->actingAs(User::factory()->superAdmin()->create()->refresh());

        Livewire::test(System::class)->callAction('checkNow')->assertNotified('Version v2.0.0 is available');
    }

    public function test_only_whitelisted_maintenance_commands_run(): void
    {
        $super = User::factory()->superAdmin()->create()->refresh();
        $commands = app(MaintenanceCommands::class);

        $this->expectException(InvalidArgumentException::class);
        $commands->run('db:wipe', $super);
    }

    public function test_allowed_command_runs_logs_and_requires_permission(): void
    {
        $super = User::factory()->superAdmin()->create()->refresh();
        $commands = app(MaintenanceCommands::class);

        $result = $commands->run('clear-views', $super);
        $this->assertSame(0, $result['exit_code']);

        $this->expectException(RuntimeException::class);
        $commands->run('clear-views', Coordinator::factory()->create()->user->refresh());
    }

    public function test_commands_are_rate_limited(): void
    {
        $super = User::factory()->superAdmin()->create()->refresh();
        RateLimiter::increment('maintenance-commands|'.$super->id, 60, MaintenanceCommands::RATE_LIMIT_PER_MINUTE);

        $this->expectException(RuntimeException::class);
        app(MaintenanceCommands::class)->run('clear-views', $super);
    }

    public function test_run_command_action_from_the_page(): void
    {
        $this->release('v1.0.0');
        $this->actingAs(User::factory()->superAdmin()->create()->refresh());

        Livewire::test(System::class)
            ->callAction('runCommand', arguments: ['key' => 'clear-views'])
            ->assertNotified()
            ->assertSet('lastRun.key', 'clear-views')
            ->assertSet('lastRun.exit_code', 0);

        Livewire::test(System::class)
            ->callAction('runCommand', arguments: ['key' => 'db:wipe'])
            ->assertNotified('Command not run');
    }
}
