<?php

namespace Database\Factories;

use App\Models\Officer;
use App\Models\Period;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Officer>
 */
class OfficerFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'unit_id' => Unit::factory(),
            'period_id' => Period::factory(),
            'division_id' => null,
            'name' => fake()->name(),
            'position' => fake()->jobTitle(),
            'photo_path' => null,
            'bio' => fake()->sentence(),
            'sort_order' => fake()->numberBetween(1, 20),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => [
            'is_active' => false,
        ]);
    }
}
