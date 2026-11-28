<?php

namespace Database\Factories;

use App\Models\Department;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Department>
 */
class DepartmentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $names = ['Computer Science and Engineering', 'Information Technology', 'Electronics and Communication Engineering', 'Mechanical Engineering', 'Artificial Intelligence and Data Science', 'Civil Engineering'];
        $name = $names[fake()->unique()->numberBetween(0, count($names) - 1)];

        return [
            'name' => $name,
            'short_name' => collect(explode(' ', $name))->reject(fn ($w) => in_array($w, ['and', 'of'], true))->map(fn ($w) => $w[0])->implode(''),
            'color' => fake()->hexColor(),
            'description' => fake()->sentence(14),
            'is_active' => true,
        ];
    }
}
