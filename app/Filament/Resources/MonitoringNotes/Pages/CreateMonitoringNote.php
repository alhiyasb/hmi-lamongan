<?php

namespace App\Filament\Resources\MonitoringNotes\Pages;

use App\Enums\MonitoringSeverity;
use App\Filament\Resources\MonitoringNotes\MonitoringNoteResource;
use App\Models\ActivityReport;
use App\Models\MonitoringNote;
use App\Models\Program;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class CreateMonitoringNote extends CreateRecord
{
    protected static string $resource = MonitoringNoteResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $actor = auth()->user();
        abort_unless($actor instanceof User && $actor->can('create', MonitoringNote::class), 403);

        $programId = isset($data['program_id']) && is_numeric($data['program_id']) ? (int) $data['program_id'] : null;
        $program = $programId !== null ? Program::query()->find($programId) : null;

        if (! $program instanceof Program) {
            throw ValidationException::withMessages(['program_id' => 'Program kerja wajib dipilih.']);
        }

        $reportId = isset($data['activity_report_id']) && is_numeric($data['activity_report_id']) ? (int) $data['activity_report_id'] : null;

        if ($reportId !== null) {
            $report = ActivityReport::query()->find($reportId);

            if (! $report instanceof ActivityReport || $report->program_id !== $program->id || $report->unit_id !== $program->unit_id) {
                throw ValidationException::withMessages([
                    'activity_report_id' => 'Laporan kegiatan tidak sesuai dengan program kerja yang dipilih.',
                ]);
            }
        }

        $rawSeverity = $data['severity'] ?? MonitoringSeverity::Info->value;
        $severity = $rawSeverity instanceof MonitoringSeverity
            ? $rawSeverity
            : (is_string($rawSeverity) ? (MonitoringSeverity::tryFrom($rawSeverity) ?? MonitoringSeverity::Info) : MonitoringSeverity::Info);
        $rawNote = $data['note'] ?? '';

        $monitoringNote = new MonitoringNote;
        $monitoringNote->forceFill([
            'program_id' => $program->id,
            'activity_report_id' => $reportId,
            'unit_id' => $program->unit_id,
            'author_id' => $actor->id,
            'severity' => $severity,
            'note' => is_string($rawNote) ? trim($rawNote) : '',
            'follow_up_required' => (bool) ($data['follow_up_required'] ?? false),
            'due_date' => $data['due_date'] ?? null,
            'resolved_at' => null,
            'resolved_by' => null,
        ])->save();

        return $monitoringNote;
    }
}
