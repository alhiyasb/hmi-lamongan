<?php

namespace App\Filament\Resources\Programs\Pages;

use App\Enums\ProgramStatus;
use App\Filament\Resources\Programs\ProgramResource;
use App\Models\Program;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CreateProgram extends CreateRecord
{
    protected static string $resource = ProgramResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $actor = auth()->user();
        abort_unless($actor instanceof User && $actor->can('create', Program::class), 403);

        $unitId = $actor->isAdminKomisariat()
            ? $actor->unit_id
            : (isset($data['unit_id']) && is_numeric($data['unit_id']) ? (int) $data['unit_id'] : null);

        if ($unitId === null) {
            throw ValidationException::withMessages(['unit_id' => 'Unit pelaksana wajib dipilih.']);
        }

        $periodId = isset($data['period_id']) && is_numeric($data['period_id']) ? (int) $data['period_id'] : null;

        if ($periodId === null) {
            throw ValidationException::withMessages(['period_id' => 'Periode wajib dipilih.']);
        }

        $divisionId = isset($data['division_id']) && is_numeric($data['division_id']) ? (int) $data['division_id'] : null;
        $rawTitle = $data['title'] ?? '';
        $rawSlug = $data['slug'] ?? '';
        $rawCode = $data['code'] ?? null;

        $program = new Program;
        $program->forceFill([
            'unit_id' => $unitId,
            'period_id' => $periodId,
            'division_id' => $divisionId,
            'created_by' => $actor->id,
            'approved_by' => null,
            'title' => is_string($rawTitle) ? trim($rawTitle) : '',
            'slug' => is_string($rawSlug) ? Str::slug($rawSlug) : '',
            'code' => is_string($rawCode) && trim($rawCode) !== '' ? trim($rawCode) : null,
            'description' => isset($data['description']) && is_string($data['description']) && trim($data['description']) !== '' ? trim($data['description']) : null,
            'target_participants' => isset($data['target_participants']) && is_string($data['target_participants']) && trim($data['target_participants']) !== '' ? trim($data['target_participants']) : null,
            'location' => isset($data['location']) && is_string($data['location']) && trim($data['location']) !== '' ? trim($data['location']) : null,
            'status' => ProgramStatus::Draft,
            'progress_percent' => isset($data['progress_percent']) && is_numeric($data['progress_percent']) ? (int) $data['progress_percent'] : 0,
            'planned_start_at' => $data['planned_start_at'] ?? null,
            'planned_end_at' => $data['planned_end_at'] ?? null,
            'budget_amount' => isset($data['budget_amount']) && is_numeric($data['budget_amount']) ? (int) $data['budget_amount'] : 0,
            'realized_budget_amount' => isset($data['realized_budget_amount']) && is_numeric($data['realized_budget_amount']) ? (int) $data['realized_budget_amount'] : 0,
            'submitted_at' => null,
            'approved_at' => null,
            'review_note' => null,
            'is_public' => false,
        ])->save();

        return $program;
    }
}
