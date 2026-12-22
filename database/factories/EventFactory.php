<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\Program;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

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
        $title = rtrim(fake()->sentence(4, false), '.');

        return [
            'unit_id' => null,
            'program_id' => null,
            'created_by' => User::factory(),
            'title' => $title,
            'slug' => Str::slug($title).'-'.fake()->unique()->numerify('####'),
            'description' => fake()->paragraph(),
            'location' => fake()->city(),
            'starts_at' => now()->addDays(7),
            'ends_at' => now()->addDays(7)->addHours(3),
            'cover_image_path' => null,
            'registration_url' => null,
            'is_published' => false,
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (Event $event): void {
            if ($event->getAttribute('unit_id') !== null) {
                return;
            }

            $program = $event->program;

            if ($program instanceof Program) {
                $event->unit_id = $program->unit_id;
            } else {
                $event->unit_id = Unit::factory()->create()->id;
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
