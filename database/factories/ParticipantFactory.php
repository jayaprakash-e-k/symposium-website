<?php

namespace Database\Factories;

use App\Enums\ParticipantSource;
use App\Enums\Role;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Participant>
 */
class ParticipantFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'college' => fake()->randomElement(['Sunrise Institute of Technology', 'Greenfield College of Engineering', 'Riverside Engineering College']),
            'department' => fake()->randomElement(['Computer Science and Engineering', 'Information Technology', 'Electronics and Communication Engineering']),
            'degree' => fake()->randomElement(['BE', 'BTECH']),
            'year_of_study' => fake()->randomElement(['I', 'II', 'III', 'IV']),
            'college_roll_no' => strtoupper(fake()->bothify('2#??###')),
            'source' => ParticipantSource::Online,
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Participant $participant): void {
            $participant->user->assignRole(Role::Participant->value);
            $participant->forceFill(['code' => 'TST'.str_pad((string) $participant->getKey(), 4, '0', STR_PAD_LEFT)])->save();
        });
    }

    public function feePaid(): static
    {
        return $this->state(fn () => [])->afterCreating(fn (Participant $p) => $p->forceFill(['fee_paid_at' => now()])->save());
    }
}
