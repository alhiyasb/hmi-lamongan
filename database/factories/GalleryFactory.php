<?php

namespace Database\Factories;

use App\Models\Gallery;
use App\Models\Program;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Gallery>
 */
class GalleryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'unit_id' => null,
            'program_id' => null,
            'uploaded_by' => User::factory(),
            'title' => rtrim(fake()->sentence(3, false), '.'),
            'caption' => fake()->sentence(),
            'image_path' => fn (): string => 'galleries/'.Str::uuid().'.jpg',
            'taken_at' => now()->toDateString(),
            'sort_order' => 0,
            'is_published' => false,
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (Gallery $gallery): void {
            if ($gallery->getAttribute('unit_id') !== null) {
                return;
            }

            $program = $gallery->program;

            if ($program instanceof Program) {
                $gallery->unit_id = $program->unit_id;
            } else {
                $gallery->unit_id = Unit::factory()->create()->id;
            }
        });
    }

    public function published(): static
    {
        return $this->state(fn (): array => [
            'is_published' => true,
        ]);
    }
}
