<?php

namespace Database\Factories;

use App\Enums\TeamGroup;
use App\Models\TeamMember;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TeamMember>
 */
class TeamMemberFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake('en_IN')->name(),
            'role' => fake()->randomElement(['Convenor', 'Event lead', 'Design lead', 'Volunteer']),
            'group' => fake()->randomElement(TeamGroup::cases()),
            'is_published' => true,
        ];
    }
}
