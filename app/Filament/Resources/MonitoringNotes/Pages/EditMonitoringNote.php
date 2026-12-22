<?php

namespace App\Filament\Resources\MonitoringNotes\Pages;

use App\Enums\MonitoringSeverity;
use App\Filament\Resources\MonitoringNotes\MonitoringNoteResource;
use App\Models\ActivityReport;
use App\Models\MonitoringNote;
use App\Models\Program;
use App\Models\User;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class EditMonitoringNote extends EditRecord
{
    protected static string $resource = MonitoringNoteResource::class;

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
        abort_unless($record instanceof MonitoringNote && $actor instanceof User && $actor->can('update', $record), 403);

        $programId = isset($data['program_id']) && is_numeric($data['program_id']) ? (int) $data['program_id'] : $record->program_id;
        $program = Program::query()->find($programId);

        if (! $program instanceof Program) {
            throw ValidationException::withMessages(['program_id' => 'Program kerja tidak ditemukan.']);
        }

        $reportId = array_key_exists('activity_report_id', $data)
            ? (is_numeric($data['activity_report_id']) ? (int) $data['activity_report_id'] : null)
            : $record->activity_report_id;

        if ($reportId !== null) {
            $report = ActivityReport::query()->find($reportId);

            if (! $report instanceof ActivityReport || $report->program_id !== $program->id || $report->unit_id !== $program->unit_id) {
                throw ValidationException::withMessages([
                    'activity_report_id' => 'Laporan kegiatan tidak sesuai dengan program kerja yang dipilih.',
                ]);
            }
        }

        $rawSeverity = $data['severity'] ?? $record->severity;
        $severity = $rawSeverity instanceof MonitoringSeverity
            ? $rawSeverity
            : (is_string($rawSeverity) ? (MonitoringSeverity::tryFrom($rawSeverity) ?? $record->severity) : $record->severity);
        $rawNote = $data['note'] ?? $record->note;

        $record->forceFill([
            'program_id' => $program->id,
            'activity_report_id' => $reportId,
            'unit_id' => $program->unit_id,
            'severity' => $severity,
            'note' => is_string($rawNote) ? trim($rawNote) : $record->note,
            'follow_up_required' => array_key_exists('follow_up_required', $data)
                ? (bool) $data['follow_up_required']
                : $record->follow_up_required,
            'due_date' => array_key_exists('due_date', $data) ? $data['due_date'] : $record->due_date,
        ])->save();

        return $record;
    }
}
