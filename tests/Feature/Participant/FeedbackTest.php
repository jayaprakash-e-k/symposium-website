<?php

namespace Tests\Feature\Participant;

use App\Enums\Attendance;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Participant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FeedbackTest extends TestCase
{
    use RefreshDatabase;

    public function test_members_rate_started_events_once_with_bounded_ratings(): void
    {
        $registration = EventRegistration::factory()->for(Event::factory()->started())->create();
        $user = $registration->leader->user;

        $this->actingAs($user)->post(route('feedback.store', $registration->event), ['rating' => 99999])->assertSessionHasErrors('rating');
        $this->actingAs($user)->post(route('feedback.store', $registration->event), ['rating' => 5])->assertSessionHasNoErrors();
        $this->actingAs($user)->post(route('feedback.store', $registration->event), ['rating' => 4])->assertSessionHasErrors('general');

        $this->assertDatabaseCount('feedback', 1);
    }

    public function test_non_members_absentees_and_future_events_cannot_be_rated(): void
    {
        $future = EventRegistration::factory()->create();
        $this->actingAs($future->leader->user)->post(route('feedback.store', $future->event), ['rating' => 5])->assertSessionHasErrors('general');

        $started = EventRegistration::factory()->for(Event::factory()->started())->create();
        $this->actingAs(Participant::factory()->create()->user)->post(route('feedback.store', $started->event), ['rating' => 5])->assertSessionHasErrors('general');

        $started->members()->update(['attendance' => Attendance::Absent]);
        $this->actingAs($started->leader->user)->post(route('feedback.store', $started->event), ['rating' => 5])->assertSessionHasErrors('general');

        $this->assertDatabaseCount('feedback', 0);
    }
}
