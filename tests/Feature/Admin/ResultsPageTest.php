<?php

namespace Tests\Feature\Admin;

use App\Filament\Pages\Results;
use App\Mail\WinnerMail;
use App\Models\Coordinator;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\EventResult;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class ResultsPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_declares_and_notifies_from_the_results_page(): void
    {
        Mail::fake();
        $event = Event::factory()->create(['name' => 'Code Relay']);
        [$a, $b] = EventRegistration::factory()->count(2)->for($event)->create();
        $this->actingAs(User::factory()->admin()->create()->refresh());

        Livewire::test(Results::class)
            ->assertCanSeeTableRecords([$event])
            ->assertSee('Not declared')
            ->callTableAction('declareResults', $event, ['position_1' => $b->id, 'position_2' => $a->id, 'notify' => false])
            ->assertHasNoTableActionErrors()
            ->assertSee('Declared')
            ->assertSee('Not yet');

        $this->assertSame([1 => $b->id, 2 => $a->id], $event->results()->pluck('event_registration_id', 'position')->all());

        Livewire::test(Results::class)->callTableAction('notifyWinners', $event)->assertSee('Notified');

        $this->assertSame(0, EventResult::query()->whereNull('notified_at')->count());
        Mail::assertQueued(WinnerMail::class, 2);
    }

    public function test_coordinators_only_see_their_events_and_participants_are_blocked(): void
    {
        $coordinator = Coordinator::factory()->create();
        $mine = Event::factory()->create();
        $other = Event::factory()->create();
        $coordinator->events()->attach($mine);

        $this->actingAs($coordinator->user->refresh());
        Livewire::test(Results::class)
            ->assertCanSeeTableRecords([$mine])
            ->assertCanNotSeeTableRecords([$other]);

        $this->actingAs(User::factory()->create());
        $this->assertFalse(Results::canAccess());
    }

    public function test_navigation_badge_counts_started_events_without_results(): void
    {
        $started = Event::factory()->create(['starts_at' => now()->subHour()]);
        EventRegistration::factory()->for($started)->create();
        Event::factory()->create(['starts_at' => now()->addDay()]);
        $this->actingAs(User::factory()->admin()->create()->refresh());

        $this->assertSame('1', Results::getNavigationBadge());
    }
}
