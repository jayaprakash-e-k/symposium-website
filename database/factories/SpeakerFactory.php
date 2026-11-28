<?php

namespace Database\Factories;

use App\Models\Speaker;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Speaker>
 */
class SpeakerFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Dr. '.fake('en_IN')->name(),
            'designation' => fake()->randomElement(['Principal Engineer', 'Director of Research', 'Professor', 'Founder & CEO']),
            'organisation' => fake()->company(),
            'bio' => fake()->paragraph(),
            'talk_title' => ucfirst(fake()->words(5, true)),
            'is_published' => true,
        ];
    }
}
