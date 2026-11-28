<?php

namespace Database\Factories;

use App\Enums\CertificateType;
use App\Models\CertificateTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CertificateTemplate>
 */
class CertificateTemplateFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->word().' '.fake()->word().' certificate',
            'type' => CertificateType::Participation,
            'orientation' => 'landscape',
            'background' => null,
            'fields' => [
                ['content' => '{{ participant.name }}', 'x_mm' => 20, 'y_mm' => 90, 'width_mm' => 257, 'font' => 'serif', 'size_pt' => 30, 'bold' => true, 'italic' => false, 'color' => '#111827', 'align' => 'center', 'uppercase' => false],
                ['content' => 'for taking part in {{ event.name }} on {{ event.date }}', 'x_mm' => 20, 'y_mm' => 112, 'width_mm' => 257, 'font' => 'sans', 'size_pt' => 13, 'bold' => false, 'italic' => false, 'color' => '#374151', 'align' => 'center', 'uppercase' => false],
            ],
            'qr' => ['enabled' => true, 'x_mm' => 255, 'y_mm' => 168, 'size_mm' => 26],
            'is_default' => false,
            'is_active' => true,
        ];
    }

    public function winner(): static
    {
        return $this->state(fn (array $attributes) => ['type' => CertificateType::Winner]);
    }

    public function default(): static
    {
        return $this->state(fn (array $attributes) => ['is_default' => true]);
    }
}
