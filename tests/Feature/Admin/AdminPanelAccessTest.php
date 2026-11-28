<?php

namespace Tests\Feature\Admin;

use App\Models\Coordinator;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\PaperSubmission;
use App\Models\Participant;
use App\Models\User;
use App\Settings\SetupSettings;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminPanelAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->settings(SetupSettings::class, ['completed_at' => CarbonImmutable::now()]);

        Mail::fake();
    }

    private function staff(User $user): User
    {
        return $user->refresh();
    }

    public function test_guests_are_sent_to_the_shared_login_page(): void
    {
        $this->get('/admin')->assertRedirect(route('login'));
        $this->get('/admin/participants')->assertRedirect(route('login'));
        $this->get('/admin/login')->assertRedirect(route('login'));
    }

    public function test_participants_cannot_access_the_panel(): void
    {
        $participant = Participant::factory()->create();

        $this->actingAs($participant->user->refresh())->get('/admin')->assertForbidden();
        $this->actingAs($participant->user->refresh())->get('/admin/participants')->assertForbidden();
    }

    public function test_inactive_staff_cannot_access_the_panel(): void
    {
        $admin = $this->staff(User::factory()->admin()->inactive()->create());

        $this->actingAs($admin)->get('/admin')->assertForbidden();
    }

    /**
     * @return array<string, array{string}>
     */
    public static function adminPages(): array
    {
        return collect([
            '/admin', '/admin/events', '/admin/events/create', '/admin/participants', '/admin/coordinators', '/admin/coordinators/create',
            '/admin/event-registrations', '/admin/paper-submissions', '/admin/payments', '/admin/feedback',
            '/admin/gallery-images', '/admin/contact-messages',
            '/admin/settings/branding', '/admin/settings/symposium', '/admin/settings/schedule', '/admin/settings/contacts',
            '/admin/settings/registration', '/admin/settings/payments', '/admin/settings/mail', '/admin/settings/content',
            '/admin/staff', '/admin/roles',
        ])->mapWithKeys(fn (string $url) => [$url => [$url]])->all();
    }

    #[DataProvider('adminPages')]
    public function test_admin_can_open_every_page(string $url): void
    {
        $admin = $this->staff(User::factory()->admin()->create());

        $this->actingAs($admin)->get($url)->assertOk();
    }

    public function test_admin_can_open_record_pages(): void
    {
        $admin = $this->staff(User::factory()->admin()->create());
        $registration = EventRegistration::factory()->create();
        $paper = PaperSubmission::query()->create([
            'event_registration_id' => $registration->getKey(),
            'event_id' => $registration->event_id,
            'title' => 'Edge AI',
            'abstract' => 'Abstract',
        ]);
        $coordinator = Coordinator::factory()->create();

        $this->actingAs($admin);
        $this->get("/admin/events/{$registration->event->slug}/edit")->assertOk();
        $this->get("/admin/participants/{$registration->leader_id}")->assertOk();
        $this->get("/admin/participants/{$registration->leader_id}/edit")->assertOk();
        $this->get("/admin/paper-submissions/{$paper->getKey()}")->assertOk();
        $this->get("/admin/coordinators/{$coordinator->getKey()}/edit")->assertOk();
    }

    public function test_event_coordinator_only_sees_their_own_events_data(): void
    {
        $coordinator = Coordinator::factory()->create();
        [$own, $other] = Event::factory()->count(2)->papers()->create();
        $coordinator->events()->attach($own);

        $ownRegistration = EventRegistration::factory()->for($own)->create();
        $otherRegistration = EventRegistration::factory()->for($other)->create();

        PaperSubmission::query()->create(['event_registration_id' => $ownRegistration->getKey(), 'event_id' => $own->getKey(), 'title' => 'Own paper title', 'abstract' => 'x']);
        $otherPaper = PaperSubmission::query()->create(['event_registration_id' => $otherRegistration->getKey(), 'event_id' => $other->getKey(), 'title' => 'Other paper title', 'abstract' => 'x']);

        $this->actingAs($coordinator->user->refresh());

        $this->get('/admin/event-registrations')->assertOk()
            ->assertSee($ownRegistration->leader->code)
            ->assertDontSee($otherRegistration->leader->code);

        $this->get('/admin/paper-submissions')->assertOk()
            ->assertSee('Own paper title')
            ->assertDontSee('Other paper title');

        $this->get('/admin/events')->assertOk()->assertSee($own->name)->assertDontSee($other->name);

        $this->get("/admin/events/{$own->slug}/edit")->assertOk();
        $this->assertContains($this->get("/admin/events/{$other->slug}/edit")->status(), [403, 404]);
        $this->assertContains($this->get("/admin/paper-submissions/{$otherPaper->getKey()}")->status(), [403, 404]);
        $this->assertContains($this->get("/admin/participants/{$otherRegistration->leader_id}")->status(), [403, 404]);
    }

    public function test_event_coordinator_cannot_reach_admin_only_areas(): void
    {
        $coordinator = Coordinator::factory()->create();
        $this->actingAs($coordinator->user->refresh());

        foreach (['/admin/coordinators', '/admin/payments', '/admin/gallery-images', '/admin/contact-messages', '/admin/settings/payments', '/admin/settings/branding', '/admin/events/create'] as $url) {
            $this->get($url)->assertForbidden();
        }
    }

    public function test_overall_coordinator_sees_all_events_but_not_settings(): void
    {
        $coordinator = Coordinator::factory()->overall()->create();
        $events = Event::factory()->count(2)->create();

        $this->actingAs($coordinator->user->refresh());

        $this->get('/admin/events')->assertOk()->assertSee($events[0]->name)->assertSee($events[1]->name);
        $this->get("/admin/events/{$events[1]->slug}/edit")->assertOk();
        $this->get('/admin/settings/payments')->assertForbidden();
        $this->get('/admin/coordinators/create')->assertForbidden();
    }
}
