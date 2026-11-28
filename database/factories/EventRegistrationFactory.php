<?php

namespace Database\Factories;

use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Participant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EventRegistration>
 */
class EventRegistrationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event_id' => Event::factory(),
            'leader_id' => Participant::factory(),
            'status' => RegistrationStatus::Confirmed,
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (EventRegistration $registration): void {
            $registration->members()->create([
                'event_id' => $registration->event_id,
                'participant_id' => $registration->leader_id,
            ]);
        });
    }
}
