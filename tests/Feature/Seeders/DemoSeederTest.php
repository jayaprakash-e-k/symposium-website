<?php

namespace Tests\Feature\Seeders;

use App\Models\Broadcast;
use App\Models\BroadcastRecipient;
use App\Models\EventRegistration;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    protected bool $setupComplete = false;

    public function test_demo_data_seeds_without_network_access(): void
    {
        Http::fake(['*' => Http::response('offline', 503)]);
        Storage::fake('public');

        $this->seed(DemoSeeder::class);

        $this->assertTrue(User::query()->where('email', 'admin@example.com')->exists());

        $teamNames = EventRegistration::query()->whereNotNull('team_name')->pluck('team_name');
        $this->assertNotEmpty($teamNames);
        $this->assertSame($teamNames->count(), $teamNames->unique()->count(), 'team names are unique');
        $this->assertContains('Byte Benders', $teamNames->all());

        Broadcast::query()->where('status', 'sent')->get()->each(function (Broadcast $broadcast): void {
            $logged = BroadcastRecipient::query()->where('broadcast_id', $broadcast->id)->count();

            $this->assertGreaterThan(0, $logged, "{$broadcast->subject} has a delivery log");
            $this->assertSame($logged, $broadcast->recipients_count);
            $this->assertSame($broadcast->failed_count, BroadcastRecipient::query()->where('broadcast_id', $broadcast->id)->where('status', BroadcastRecipient::FAILED)->count());
        });
    }
}
