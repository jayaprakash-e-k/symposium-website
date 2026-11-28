<?php

namespace App\Jobs;

use App\Mail\CustomMail;
use App\Models\Broadcast;
use App\Models\User;
use App\Services\Mail\BroadcastAudience;
use App\Services\Mail\TemplateMailer;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Sends one personalised email per recipient, in chunks, tracking delivery counts.
 */
class SendBroadcast implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 3600;

    public function __construct(public Broadcast $broadcast)
    {
        $this->afterCommit();
    }

    public function handle(BroadcastAudience $audience, TemplateMailer $mailer): void
    {
        $broadcast = $this->broadcast->fresh();
        $author = $broadcast?->author;

        if ($broadcast === null || $author === null || ! in_array($broadcast->status, ['queued', 'sending'], true)) {
            return;
        }

        $broadcast->forceFill(['status' => 'sending'])->save();

        $audience->query($broadcast->audience, $author)
            ->with('participant.events:id,name')
            ->chunkById(100, function (Collection $users) use ($broadcast, $audience, $mailer): void {
                $sent = 0;
                $failed = 0;

                /** @var User $user */
                foreach ($users as $user) {
                    try {
                        $rendered = $mailer->renderContent($broadcast->subject, $broadcast->body, $audience->valuesFor($user, $mailer));
                        Mail::to($user->email, $user->name)->send(new CustomMail($rendered));
                        $sent++;
                    } catch (Throwable $e) {
                        report($e);
                        $failed++;
                    }
                }

                $broadcast->increment('sent_count', $sent);
                $broadcast->increment('failed_count', $failed);
            });

        $broadcast->forceFill(['status' => 'sent', 'sent_at' => now()])->save();
    }

    public function failed(Throwable $exception): void
    {
        $this->broadcast->forceFill(['status' => 'failed'])->save();
    }
}
