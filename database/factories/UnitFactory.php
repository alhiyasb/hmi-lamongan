<?php

namespace Database\Factories;

use App\Enums\UnitType;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Unit>
 */
class UnitFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = 'Komisariat '.fake()->unique()->city();

        return [
            'parent_id' => null,
            'type' => UnitType::Komisariat,
            'name' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->numerify('###'),
            'code' => strtoupper(fake()->unique()->bothify('KOM-###??')),
            'description' => fake()->sentence(),
            'address' => fake()->address(),
            'email' => fake()->safeEmail(),
            'phone' => null,
            'instagram' => null,
            'is_active' => true,
        ];
    }

    public function cabang(): static
    {
        return $this->state(function (): array {
            $name = 'Cabang '.fake()->unique()->city();

            return [
                'parent_id' => null,
                'type' => UnitType::Cabang,
                'name' => $name,
                'slug' => Str::slug($name).'-'.fake()->unique()->numerify('###'),
                'code' => strtoupper(fake()->unique()->bothify('CAB-###??')),
            ];
        });
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => [
            'is_active' => false,
        ]);
    }
}
