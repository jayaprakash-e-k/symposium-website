<?php

namespace App\Jobs;

use App\Mail\CustomMail;
use App\Models\Broadcast;
use App\Models\BroadcastRecipient;
use App\Models\User;
use App\Services\Mail\BroadcastAudience;
use App\Services\Mail\TemplateMailer;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Sends one personalised email per recipient, in chunks, logging each delivery.
 *
 * With $onlyFailed it re-sends just the recipients whose previous attempt failed.
 * Re-running is safe: recipients already marked sent are skipped.
 */
class SendBroadcast implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 3600;

    public function __construct(public Broadcast $broadcast, public bool $onlyFailed = false)
    {
        $this->afterCommit();
    }

    public function handle(BroadcastAudience $audience, TemplateMailer $mailer): void
    {
        $broadcast = $this->broadcast->fresh();
        $author = $broadcast?->author;

        if ($broadcast === null || $author === null) {
            return;
        }

        if ($this->onlyFailed) {
            $this->retryFailed($broadcast, $audience, $mailer);

            return;
        }

        if (! in_array($broadcast->status, ['queued', 'sending'], true)) {
            return;
        }

        $broadcast->forceFill(['status' => 'sending'])->save();

        $audience->query($broadcast->audience, $author)
            ->with('participant.events:id,name')
            ->chunkById(100, function (Collection $users) use ($broadcast, $audience, $mailer): void {
                /** @var User $user */
                foreach ($users as $user) {
                    $recipient = BroadcastRecipient::query()->firstOrCreate(
                        ['broadcast_id' => $broadcast->getKey(), 'user_id' => $user->getKey()],
                        ['participant_id' => $user->participant?->getKey(), 'email' => $user->email, 'name' => $user->name, 'status' => BroadcastRecipient::QUEUED],
                    );

                    if ($recipient->status !== BroadcastRecipient::SENT) {
                        $this->deliver($broadcast, $recipient, $user, $audience, $mailer);
                    }
                }

                $broadcast->syncCounts();
            });

        $broadcast->syncCounts();
        $broadcast->forceFill(['status' => 'sent', 'sent_at' => now()])->save();
    }

    private function retryFailed(Broadcast $broadcast, BroadcastAudience $audience, TemplateMailer $mailer): void
    {
        $broadcast->recipients()
            ->where('status', BroadcastRecipient::FAILED)
            ->with('user.participant.events:id,name')
            ->chunkById(100, function (Collection $recipients) use ($broadcast, $audience, $mailer): void {
                /** @var BroadcastRecipient $recipient */
                foreach ($recipients as $recipient) {
                    if ($recipient->user === null) {
                        $recipient->forceFill(['error' => 'Account no longer exists.'])->save();

                        continue;
                    }

                    $this->deliver($broadcast, $recipient, $recipient->user, $audience, $mailer);
                }
            });

        $broadcast->syncCounts();
    }

    private function deliver(Broadcast $broadcast, BroadcastRecipient $recipient, User $user, BroadcastAudience $audience, TemplateMailer $mailer): void
    {
        $recipient->attempts++;

        try {
            $rendered = $mailer->renderContent($broadcast->subject, $broadcast->body, $audience->valuesFor($user, $mailer));
            Mail::to($user->email, $user->name)->send(new CustomMail($rendered));
            $recipient->forceFill(['status' => BroadcastRecipient::SENT, 'error' => null, 'sent_at' => now(), 'email' => $user->email])->save();
        } catch (Throwable $e) {
            report($e);
            $recipient->forceFill(['status' => BroadcastRecipient::FAILED, 'error' => BroadcastRecipient::describeError($e)])->save();
        }
    }

    public function failed(Throwable $exception): void
    {
        if (! $this->onlyFailed) {
            $this->broadcast->forceFill(['status' => 'failed'])->save();
        }
    }
}
