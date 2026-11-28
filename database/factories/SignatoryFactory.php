<?php

namespace Database\Factories;

use App\Models\Signatory;
use App\Services\Signatures\SignatureDrawing;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * @extends Factory<Signatory>
 */
class SignatoryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Dr. '.fake()->name(),
            'designation' => fake()->randomElement(['Principal', 'Convenor', 'Head of the Department']),
            'department_id' => null,
            'signature_path' => Signatory::DIRECTORY.'/'.Str::random(20).'.png',
            'is_active' => true,
            'sort_order' => 0,
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Signatory $signatory): void {
            $disk = Storage::disk(Signatory::DISK);

            if (! $disk->exists($signatory->signature_path)) {
                $disk->put($signatory->signature_path, SignatureDrawing::png($signatory->name));
            }
        });
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => ['is_active' => false]);
    }
}
