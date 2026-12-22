<?php

namespace Database\Factories;

use App\Enums\MonitoringSeverity;
use App\Models\MonitoringNote;
use App\Models\Program;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MonitoringNote>
 */
class MonitoringNoteFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'program_id' => Program::factory(),
            'activity_report_id' => null,
            'unit_id' => null,
            'author_id' => User::factory(),
            'severity' => MonitoringSeverity::Info,
            'note' => fake()->paragraph(),
            'follow_up_required' => false,
            'due_date' => null,
            'resolved_at' => null,
            'resolved_by' => null,
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (MonitoringNote $note): void {
            if ($note->getAttribute('unit_id') !== null) {
                return;
            }

            $program = $note->program;

            if ($program instanceof Program) {
                $note->unit_id = $program->unit_id;
            } else {
                $note->unit_id = Unit::factory()->create()->id;
            }
        });
    }
}
