<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\Broadcasts\BroadcastResource;
use App\Filament\Resources\Broadcasts\Pages\ViewBroadcast;
use App\Filament\Resources\Broadcasts\RelationManagers\RecipientsRelationManager;
use App\Jobs\SendBroadcast;
use App\Models\Broadcast;
use App\Models\BroadcastRecipient;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class BroadcastDeliveryLogTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        config(['mail.default' => 'array']);
        $this->admin = User::factory()->admin()->create()->refresh();
    }

    private function broadcast(int $recipients): Broadcast
    {
        $broadcast = new Broadcast(['subject' => 'Hello {{ recipient.name }}', 'body' => '<p>Hi</p>', 'audience' => ['type' => 'all']]);
        $broadcast->forceFill(['status' => 'queued', 'created_by' => $this->admin->id, 'recipients_count' => $recipients])->save();

        return $broadcast;
    }

    private function failDeliveriesTo(string $email): void
    {
        Event::listen(MessageSending::class, function (MessageSending $event) use ($email): void {
            foreach ($event->message->getTo() as $address) {
                if ($address->getAddress() === $email) {
                    throw new RuntimeException('Failed to authenticate with username "smtp-user" token abcdefghijklmnopqrstuvwxyz0123456789');
                }
            }
        });
    }

    public function test_every_recipient_is_logged_with_its_outcome(): void
    {
        $participants = Participant::factory()->count(3)->create();
        $bad = $participants[1];
        $this->failDeliveriesTo($bad->user->email);
        $broadcast = $this->broadcast(3);

        SendBroadcast::dispatchSync($broadcast);

        $broadcast->refresh();
        $this->assertSame('sent', $broadcast->status);
        $this->assertSame(2, $broadcast->sent_count);
        $this->assertSame(1, $broadcast->failed_count);
        $this->assertSame(3, $broadcast->recipients()->count());

        $failed = $broadcast->recipients()->where('status', BroadcastRecipient::FAILED)->sole();
        $this->assertSame($bad->user->email, $failed->email);
        $this->assertSame($bad->id, $failed->participant_id);
        $this->assertStringStartsWith('RuntimeException: Failed to authenticate', $failed->error);
        $this->assertStringNotContainsString('smtp-user', $failed->error);
        $this->assertStringNotContainsString('abcdefghijklmnopqrstuvwxyz', $failed->error);
        $this->assertNull($failed->sent_at);
        $this->assertSame(2, $broadcast->recipients()->where('status', BroadcastRecipient::SENT)->whereNotNull('sent_at')->count());
    }

    public function test_retry_resends_only_failed_recipients_and_updates_counts(): void
    {
        $participants = Participant::factory()->count(2)->create();
        $this->failDeliveriesTo($participants[0]->user->email);
        $broadcast = $this->broadcast(2);
        SendBroadcast::dispatchSync($broadcast);
        Event::forget(MessageSending::class);

        $sentTo = [];
        Event::listen(MessageSending::class, function (MessageSending $event) use (&$sentTo): void {
            $sentTo[] = $event->message->getTo()[0]->getAddress();
        });

        $this->actingAs($this->admin);
        Livewire::test(RecipientsRelationManager::class, ['ownerRecord' => $broadcast->refresh(), 'pageClass' => ViewBroadcast::class])
            ->assertCanSeeTableRecords($broadcast->recipients)
            ->filterTable('status', BroadcastRecipient::FAILED)
            ->assertCanSeeTableRecords($broadcast->recipients()->where('status', 'failed')->get())
            ->assertCanNotSeeTableRecords($broadcast->recipients()->where('status', 'sent')->get())
            ->callTableAction('retryFailed');

        $this->assertSame([$participants[0]->user->email], $sentTo);
        $broadcast->refresh();
        $this->assertSame(2, $broadcast->sent_count);
        $this->assertSame(0, $broadcast->failed_count);
        $this->assertSame(2, $broadcast->recipients()->where('email', $participants[0]->user->email)->value('attempts'));
    }

    public function test_rerunning_the_job_does_not_send_twice(): void
    {
        Participant::factory()->count(2)->create();
        $broadcast = $this->broadcast(2);
        SendBroadcast::dispatchSync($broadcast);

        $count = 0;
        Event::listen(MessageSending::class, function () use (&$count): void {
            $count++;
        });

        $broadcast->forceFill(['status' => 'sending'])->save();
        SendBroadcast::dispatchSync($broadcast);

        $this->assertSame(0, $count);
        $this->assertSame(2, $broadcast->refresh()->sent_count);
    }

    public function test_view_page_shows_the_log_and_retry_is_hidden_when_nothing_failed(): void
    {
        Participant::factory()->create();
        $broadcast = $this->broadcast(1);
        SendBroadcast::dispatchSync($broadcast);

        $this->actingAs($this->admin);
        $this->get(BroadcastResource::getUrl('view', ['record' => $broadcast]))->assertOk();
        $this->assertTrue(RecipientsRelationManager::canViewForRecord($broadcast->refresh(), ViewBroadcast::class));
        $draft = Broadcast::query()->create(['subject' => 'Draft', 'body' => '<p>x</p>', 'audience' => ['type' => 'all']]);
        $this->assertFalse(RecipientsRelationManager::canViewForRecord($draft->refresh(), ViewBroadcast::class));
        Livewire::test(ViewBroadcast::class, ['record' => $broadcast->getKey()])->assertActionHidden('retryFailed');
    }
}
