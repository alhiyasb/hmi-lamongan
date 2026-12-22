<?php

namespace Database\Factories;

use App\Enums\ProgramStatus;
use App\Models\Division;
use App\Models\Period;
use App\Models\Program;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Program>
 */
class ProgramFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = 'Proker '.rtrim(fake()->sentence(3, false), '.');

        return [
            'unit_id' => Unit::factory(),
            'period_id' => Period::factory(),
            'division_id' => Division::factory(),
            'created_by' => User::factory(),
            'approved_by' => null,
            'title' => ucfirst($title),
            'slug' => Str::slug($title).'-'.fake()->unique()->numerify('####'),
            'code' => strtoupper(fake()->unique()->bothify('PRG-####??')),
            'description' => fake()->paragraph(),
            'target_participants' => 'Kader dan pengurus',
            'location' => fake()->city(),
            'status' => ProgramStatus::Draft,
            'progress_percent' => 0,
            'planned_start_at' => now()->addWeeks(2)->toDateString(),
            'planned_end_at' => now()->addWeeks(3)->toDateString(),
            'budget_amount' => fake()->numberBetween(500_000, 10_000_000),
            'realized_budget_amount' => 0,
            'submitted_at' => null,
            'approved_at' => null,
            'review_note' => null,
            'is_public' => false,
        ];
    }

    public function publiclyVisible(): static
    {
        return $this->state(fn (): array => [
            'is_public' => true,
        ]);
    }
}
