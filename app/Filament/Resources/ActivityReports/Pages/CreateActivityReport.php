<?php

namespace App\Filament\Resources\ActivityReports\Pages;

use App\Enums\ActivityReportStatus;
use App\Filament\Resources\ActivityReports\ActivityReportResource;
use App\Models\ActivityReport;
use App\Models\Program;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class CreateActivityReport extends CreateRecord
{
    protected static string $resource = ActivityReportResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $actor = auth()->user();
        abort_unless($actor instanceof User && $actor->can('create', ActivityReport::class), 403);

        $programId = isset($data['program_id']) && is_numeric($data['program_id']) ? (int) $data['program_id'] : null;
        $program = $programId !== null ? Program::query()->find($programId) : null;

        if (! $program instanceof Program) {
            throw ValidationException::withMessages(['program_id' => 'Program kerja wajib dipilih.']);
        }

        abort_unless($actor->canManageUnit($program->unit_id), 403);

        $rawTitle = $data['title'] ?? '';
        $rawSummary = $data['summary'] ?? '';

        $report = new ActivityReport;
        $report->forceFill([
            'program_id' => $program->id,
            'unit_id' => $program->unit_id,
            'submitted_by' => $actor->id,
            'reviewed_by' => null,
            'title' => is_string($rawTitle) ? trim($rawTitle) : '',
            'activity_date' => $data['activity_date'] ?? now()->toDateString(),
            'location' => isset($data['location']) && is_string($data['location']) && trim($data['location']) !== '' ? trim($data['location']) : null,
            'participants_count' => isset($data['participants_count']) && is_numeric($data['participants_count']) ? (int) $data['participants_count'] : 0,
            'summary' => is_string($rawSummary) ? trim($rawSummary) : '',
            'outcomes' => isset($data['outcomes']) && is_string($data['outcomes']) && trim($data['outcomes']) !== '' ? trim($data['outcomes']) : null,
            'obstacles' => isset($data['obstacles']) && is_string($data['obstacles']) && trim($data['obstacles']) !== '' ? trim($data['obstacles']) : null,
            'budget_spent' => isset($data['budget_spent']) && is_numeric($data['budget_spent']) ? (int) $data['budget_spent'] : 0,
            'status' => ActivityReportStatus::Draft,
            'review_note' => null,
            'submitted_at' => null,
            'reviewed_at' => null,
        ])->save();

        return $report;
    }
}
