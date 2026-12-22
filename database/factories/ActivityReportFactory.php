<?php

namespace Database\Factories;

use App\Enums\ActivityReportStatus;
use App\Models\ActivityReport;
use App\Models\Program;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ActivityReport>
 */
class ActivityReportFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'program_id' => Program::factory(),
            'unit_id' => null,
            'submitted_by' => User::factory(),
            'reviewed_by' => null,
            'title' => fake()->sentence(4),
            'activity_date' => now()->toDateString(),
            'location' => fake()->city(),
            'participants_count' => fake()->numberBetween(10, 120),
            'summary' => fake()->paragraph(),
            'outcomes' => fake()->sentence(),
            'obstacles' => null,
            'budget_spent' => fake()->numberBetween(100_000, 2_000_000),
            'status' => ActivityReportStatus::Draft,
            'review_note' => null,
            'submitted_at' => null,
            'reviewed_at' => null,
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (ActivityReport $report): void {
            if ($report->getAttribute('unit_id') !== null) {
                return;
            }

            $program = $report->program;

            if ($program instanceof Program) {
                $report->unit_id = $program->unit_id;
            } else {
                $report->unit_id = Unit::factory()->create()->id;
            }
        });
    }
}
