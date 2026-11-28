<?php

namespace App\Http\Controllers\Participant;

use App\Enums\Attendance;
use App\Exceptions\DomainRuleException;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Feedback;
use App\Settings\ScheduleSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class FeedbackController extends Controller
{
    public function index(Request $request, ScheduleSettings $schedule): View
    {
        $participant = $this->currentParticipant($request);
        $given = $participant->feedback()->pluck('event_id');

        $eligible = $participant->memberships()
            ->with('event')
            ->where(fn ($q) => $q->whereNull('attendance')->orWhere('attendance', '!=', Attendance::Absent))
            ->whereHas('event', fn ($q) => $q->where('starts_at', '<=', now()))
            ->get()
            ->pluck('event');

        return view('participant.feedback', [
            'open' => $schedule->feedbackIsOpen(),
            'pending' => $eligible->reject(fn (Event $event) => $given->contains($event->getKey())),
            'submitted' => $participant->feedback()->with('event')->latest()->get(),
        ]);
    }

    public function store(Request $request, Event $event, ScheduleSettings $schedule): RedirectResponse
    {
        Gate::authorize('create', Feedback::class);

        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comments' => ['nullable', 'string', 'max:1000'],
        ]);

        $participant = $this->currentParticipant($request);

        $attended = $participant->memberships()
            ->where('event_id', $event->getKey())
            ->where(fn ($q) => $q->whereNull('attendance')->orWhere('attendance', '!=', Attendance::Absent))
            ->exists();

        if (! $attended || ! $event->hasStarted() || ! $schedule->feedbackIsOpen()) {
            throw new DomainRuleException('Feedback is only open to participants after the event has started.');
        }

        $feedback = Feedback::query()->firstOrCreate(
            ['event_id' => $event->getKey(), 'participant_id' => $participant->getKey()],
            $data,
        );

        if (! $feedback->wasRecentlyCreated) {
            throw new DomainRuleException('You have already given feedback for this event.');
        }

        return back()->with('status', __('Thank you for your feedback!'));
    }
}
