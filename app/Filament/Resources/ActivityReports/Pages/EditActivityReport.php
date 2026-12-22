<?php

namespace App\Filament\Resources\ActivityReports\Pages;

use App\Filament\Resources\ActivityReports\ActivityReportResource;
use App\Models\ActivityReport;
use App\Models\Program;
use App\Models\User;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class EditActivityReport extends EditRecord
{
    protected static string $resource = ActivityReportResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $actor = auth()->user();
        abort_unless($record instanceof ActivityReport && $actor instanceof User && $actor->can('update', $record), 403);

        $hasDependents = $record->monitoringNotes()->exists()
            || $record->attachments()->exists();

        $programId = $hasDependents
            ? $record->program_id
            : (isset($data['program_id']) && is_numeric($data['program_id']) ? (int) $data['program_id'] : $record->program_id);

        $program = Program::query()->find($programId);

        if (! $program instanceof Program) {
            throw ValidationException::withMessages(['program_id' => 'Program kerja tidak ditemukan.']);
        }

        abort_unless($actor->canManageUnit($program->unit_id), 403);

        $rawTitle = $data['title'] ?? $record->title;
        $rawSummary = $data['summary'] ?? $record->summary;

        $record->forceFill([
            'program_id' => $program->id,
            'unit_id' => $program->unit_id,
            'title' => is_string($rawTitle) ? trim($rawTitle) : $record->title,
            'activity_date' => $data['activity_date'] ?? $record->activity_date,
            'location' => array_key_exists('location', $data)
                ? (is_string($data['location']) && trim($data['location']) !== '' ? trim($data['location']) : null)
                : $record->location,
            'participants_count' => isset($data['participants_count']) && is_numeric($data['participants_count']) ? (int) $data['participants_count'] : $record->participants_count,
            'summary' => is_string($rawSummary) ? trim($rawSummary) : $record->summary,
            'outcomes' => array_key_exists('outcomes', $data)
                ? (is_string($data['outcomes']) && trim($data['outcomes']) !== '' ? trim($data['outcomes']) : null)
                : $record->outcomes,
            'obstacles' => array_key_exists('obstacles', $data)
                ? (is_string($data['obstacles']) && trim($data['obstacles']) !== '' ? trim($data['obstacles']) : null)
                : $record->obstacles,
            'budget_spent' => isset($data['budget_spent']) && is_numeric($data['budget_spent']) ? (int) $data['budget_spent'] : $record->budget_spent,
        ])->save();

        return $record;
    }
}
