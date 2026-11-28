<?php

namespace Database\Factories;

use App\Enums\EventCategory;
use App\Enums\FeeMode;
use App\Models\Event;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Event>
 */
class EventFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = ucwords(fake()->unique()->word().' '.fake()->word());

        return [
            'name' => $name,
            'category' => EventCategory::Technical,
            'department' => 'CSE',
            'description' => fake()->paragraph(),
            'rules' => fake()->paragraph(),
            'venue' => 'Seminar Hall '.fake()->numberBetween(1, 5),
            'starts_at' => now()->addDays(20),
            'is_team' => false,
            'min_team_size' => 1,
            'max_team_size' => 1,
            'fee' => 0,
            'fee_mode' => FeeMode::PerTeam,
            'registration_open' => true,
            'accepts_papers' => false,
            'is_published' => true,
        ];
    }

    public function team(int $min = 1, int $max = 3): static
    {
        return $this->state(fn () => ['is_team' => true, 'min_team_size' => $min, 'max_team_size' => $max]);
    }

    public function paid(int $paise = 10000, FeeMode $mode = FeeMode::PerTeam): static
    {
        return $this->state(fn () => ['fee' => $paise, 'fee_mode' => $mode]);
    }

    public function papers(): static
    {
        return $this->state(fn () => ['accepts_papers' => true]);
    }

    public function closed(): static
    {
        return $this->state(fn () => ['registration_open' => false]);
    }

    public function started(): static
    {
        return $this->state(fn () => ['starts_at' => now()->subHour()]);
    }
}
