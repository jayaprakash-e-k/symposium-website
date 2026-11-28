<?php

namespace App\Http\Controllers;

use App\Enums\EventCategory;
use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EventController extends Controller
{
    public function index(Request $request): View
    {
        $category = EventCategory::tryFrom((string) $request->query('category'));

        return view('events.index', [
            'events' => Event::query()
                ->published()
                ->with('departmentRecord')
                ->when($category, fn ($query) => $query->where('category', $category))
                ->ordered()
                ->get(),
            'category' => $category,
        ]);
    }

    public function show(Request $request, Event $event): View
    {
        abort_unless($event->is_published, 404);

        $event->load('coordinators.user');
        $participant = $request->user()?->participant;

        return view('events.show', [
            'event' => $event,
            'registration' => $participant?->memberships()->where('event_id', $event->getKey())->with('registration')->first()?->registration,
            'participant' => $participant,
        ]);
    }
}
