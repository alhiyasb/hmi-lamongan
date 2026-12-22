<?php

namespace Database\Factories;

use App\Enums\ProgramStageStatus;
use App\Models\Program;
use App\Models\ProgramStage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProgramStage>
 */
class ProgramStageFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'program_id' => Program::factory(),
            'title' => 'Tahap '.rtrim(fake()->sentence(3, false), '.'),
            'description' => fake()->sentence(),
            'status' => ProgramStageStatus::Pending,
            'sort_order' => fake()->numberBetween(1, 10),
            'due_date' => now()->addWeeks(2)->toDateString(),
            'completed_at' => null,
            'completed_by' => null,
        ];
    }
}
