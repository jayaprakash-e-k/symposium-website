<?php

namespace Database\Factories;

use App\Enums\CoordinatorPosition;
use App\Enums\Role;
use App\Models\Coordinator;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Coordinator>
 */
class CoordinatorFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'identifier' => strtoupper(fake()->bothify('##??###')),
            'department' => 'Computer Science and Engineering',
            'position' => CoordinatorPosition::Student,
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(fn (Coordinator $coordinator) => $coordinator->user->assignRole(Role::Coordinator->value));
    }

    public function overall(): static
    {
        return $this->state(fn () => ['position' => CoordinatorPosition::Faculty])
            ->afterCreating(fn (Coordinator $coordinator) => $coordinator->user->syncRoles([Role::OverallCoordinator->value]));
    }
}
