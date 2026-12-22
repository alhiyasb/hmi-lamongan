<?php

namespace App\Filament\Resources\Programs\Pages;

use App\Filament\Resources\Programs\ProgramResource;
use App\Models\Program;
use App\Models\User;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class EditProgram extends EditRecord
{
    protected static string $resource = ProgramResource::class;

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
        abort_unless($record instanceof Program && $actor instanceof User && $actor->can('update', $record), 403);

        $hasDependents = $record->activityReports()->exists()
            || $record->monitoringNotes()->exists()
            || $record->attachments()->exists();

        $unitId = ($actor->isAdminKomisariat() || $hasDependents)
            ? $record->unit_id
            : (isset($data['unit_id']) && is_numeric($data['unit_id']) ? (int) $data['unit_id'] : $record->unit_id);

        $rawTitle = $data['title'] ?? $record->title;
        $rawSlug = $data['slug'] ?? $record->slug;
        $rawCode = array_key_exists('code', $data) ? $data['code'] : $record->code;

        $record->forceFill([
            'unit_id' => $unitId,
            'period_id' => isset($data['period_id']) && is_numeric($data['period_id']) ? (int) $data['period_id'] : $record->period_id,
            'division_id' => array_key_exists('division_id', $data)
                ? (is_numeric($data['division_id']) ? (int) $data['division_id'] : null)
                : $record->division_id,
            'title' => is_string($rawTitle) ? trim($rawTitle) : $record->title,
            'slug' => is_string($rawSlug) ? Str::slug($rawSlug) : $record->slug,
            'code' => is_string($rawCode) && trim($rawCode) !== '' ? trim($rawCode) : null,
            'description' => array_key_exists('description', $data)
                ? (is_string($data['description']) && trim($data['description']) !== '' ? trim($data['description']) : null)
                : $record->description,
            'target_participants' => array_key_exists('target_participants', $data)
                ? (is_string($data['target_participants']) && trim($data['target_participants']) !== '' ? trim($data['target_participants']) : null)
                : $record->target_participants,
            'location' => array_key_exists('location', $data)
                ? (is_string($data['location']) && trim($data['location']) !== '' ? trim($data['location']) : null)
                : $record->location,
            'progress_percent' => isset($data['progress_percent']) && is_numeric($data['progress_percent']) ? (int) $data['progress_percent'] : $record->progress_percent,
            'planned_start_at' => array_key_exists('planned_start_at', $data) ? $data['planned_start_at'] : $record->planned_start_at,
            'planned_end_at' => array_key_exists('planned_end_at', $data) ? $data['planned_end_at'] : $record->planned_end_at,
            'budget_amount' => isset($data['budget_amount']) && is_numeric($data['budget_amount']) ? (int) $data['budget_amount'] : $record->budget_amount,
            'realized_budget_amount' => isset($data['realized_budget_amount']) && is_numeric($data['realized_budget_amount']) ? (int) $data['realized_budget_amount'] : $record->realized_budget_amount,
        ])->save();

        return $record;
    }
}
