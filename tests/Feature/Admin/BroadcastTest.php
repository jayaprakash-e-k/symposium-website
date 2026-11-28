<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\Broadcasts\Pages\CreateBroadcast;
use App\Filament\Resources\Broadcasts\Pages\EditBroadcast;
use App\Jobs\SendBroadcast;
use App\Mail\CustomMail;
use App\Models\Broadcast;
use App\Models\Coordinator;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Participant;
use App\Models\User;
use App\Services\Mail\BroadcastAudience;
use App\Settings\SetupSettings;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class BroadcastTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->settings(SetupSettings::class, ['completed_at' => CarbonImmutable::now()]);
    }

    public function test_scoped_coordinator_only_reaches_participants_of_their_events(): void
    {
        $coordinator = Coordinator::factory()->create();
        $mine = Event::factory()->create();
        $other = Event::factory()->create();
        $coordinator->events()->attach($mine);

        $inMine = EventRegistration::factory()->for($mine)->create()->leader;
        $inOther = EventRegistration::factory()->for($other)->create()->leader;
        Participant::factory()->create(); // unregistered

        $audience = app(BroadcastAudience::class);
        $user = $coordinator->user->refresh();

        foreach ([['type' => 'all'], ['type' => 'events', 'events' => [$mine->id, $other->id]], ['type' => 'leaders']] as $filter) {
            $ids = $audience->query($filter, $user)->pluck('id')->all();
            $this->assertSame([$inMine->user_id], $ids, json_encode($filter));
        }

        $this->assertArrayNotHasKey('staff', $audience->options($user));
        $this->assertSame([], $audience->query(['type' => 'staff', 'roles' => ['admin']], $user)->pluck('id')->all());
        $this->assertArrayNotHasKey($other->id, $audience->eventOptions($user));
        $this->assertNotContains($inOther->user_id, $audience->query(['type' => 'all'], $user)->pluck('id')->all());
    }

    public function test_admin_audiences(): void
    {
        $admin = User::factory()->admin()->create()->refresh();
        $paid = Participant::factory()->feePaid()->create();
        $unpaid = Participant::factory()->create();
        $staff = Coordinator::factory()->create()->user;

        $audience = app(BroadcastAudience::class);

        $this->assertEqualsCanonicalizing([$paid->user_id, $unpaid->user_id], $audience->query(['type' => 'all'], $admin)->pluck('id')->all());
        $this->assertSame([$unpaid->user_id], $audience->query(['type' => 'fee_unpaid'], $admin)->pluck('id')->all());
        $this->assertSame([$staff->id], $audience->query(['type' => 'staff', 'roles' => ['coordinator']], $admin)->pluck('id')->all());
    }

    public function test_job_sends_personalised_mail_and_counts(): void
    {
        Mail::fake();
        $admin = User::factory()->admin()->create()->refresh();
        $participants = Participant::factory()->count(3)->create();

        $broadcast = new Broadcast(['subject' => 'Hi {{ recipient.name }}', 'body' => '<p>Your ID is {{ participant.code }}</p>', 'audience' => ['type' => 'all']]);
        $broadcast->forceFill(['status' => 'queued', 'created_by' => $admin->id, 'recipients_count' => 3])->save();

        SendBroadcast::dispatchSync($broadcast);

        $broadcast->refresh();
        $this->assertSame('sent', $broadcast->status);
        $this->assertSame(3, $broadcast->sent_count);
        $this->assertSame(0, $broadcast->failed_count);
        $this->assertNotNull($broadcast->sent_at);

        foreach ($participants as $participant) {
            Mail::assertSent(CustomMail::class, fn (CustomMail $mail) => $mail->hasTo($participant->user->email)
                && $mail->rendered->subject === 'Hi '.$participant->user->name
                && str_contains($mail->rendered->html, (string) $participant->code));
        }
    }

    public function test_compose_and_send_from_the_panel(): void
    {
        Mail::fake();
        $admin = User::factory()->admin()->create()->refresh();
        $this->actingAs($admin);
        $participant = Participant::factory()->create();

        Livewire::test(CreateBroadcast::class)
            ->fillForm(['subject' => 'Reminder for {{ recipient.name }}', 'body' => '<p>See you soon</p>', 'audience' => ['type' => 'all']])
            ->call('create')
            ->assertHasNoFormErrors();

        $broadcast = Broadcast::query()->firstOrFail();
        $this->assertSame('draft', $broadcast->status);

        Livewire::test(EditBroadcast::class, ['record' => $broadcast->getKey()])->callAction('send');

        $broadcast->refresh();
        $this->assertSame('sent', $broadcast->status);
        $this->assertSame(1, $broadcast->recipients_count);
        Mail::assertSent(CustomMail::class, fn (CustomMail $mail) => $mail->hasTo($participant->user->email));

        $this->assertFalse($admin->can('update', $broadcast), 'sent announcements are read-only');
    }

    public function test_participants_and_unpermitted_staff_cannot_open_announcements(): void
    {
        $this->actingAs(Participant::factory()->create()->user);
        $this->get('/admin/announcements')->assertForbidden();

        $this->actingAs(Coordinator::factory()->create()->user->refresh());
        $this->get('/admin/announcements')->assertForbidden();
    }
}
