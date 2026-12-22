<?php

use App\Enums\ActivityReportStatus;
use App\Enums\AttachmentCategory;
use App\Enums\AttachmentVisibility;
use App\Enums\MonitoringSeverity;
use App\Enums\ProgramStageStatus;
use App\Enums\ProgramStatus;
use App\Models\ActivityReport;
use App\Models\Attachment;
use App\Models\MonitoringNote;
use App\Models\Program;
use App\Models\ProgramStage;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('proker terhubung ke relasi organisasi, tahapan berurutan, dan default tidak publik', function () {
    $program = Program::factory()->create();
    ProgramStage::factory()->for($program)->create(['sort_order' => 2]);
    ProgramStage::factory()->for($program)->create(['sort_order' => 1]);

    expect($program->unit)->not->toBeNull()
        ->and($program->period)->not->toBeNull()
        ->and($program->division)->not->toBeNull()
        ->and($program->creator)->not->toBeNull()
        ->and($program->status)->toBe(ProgramStatus::Draft)
        ->and($program->is_public)->toBeFalse()
        ->and($program->stages->pluck('sort_order')->all())->toBe([1, 2])
        ->and($program->stages->first()?->status)->toBe(ProgramStageStatus::Pending)
        ->and(Program::query()->public()->count())->toBe(0);

    $program->forceFill(['is_public' => true])->save();

    expect(Program::query()->public()->count())->toBe(1);
});

test('laporan, catatan pemantauan, dan lampiran polimorfik mewarisi unit yang konsisten', function () {
    $program = Program::factory()->create();
    $report = ActivityReport::factory()->for($program)->create();
    $note = MonitoringNote::factory()->for($program)->for($report)->create();

    $programAttachment = Attachment::factory()->for($program, 'attachable')->create();
    $reportAttachment = Attachment::factory()->for($report, 'attachable')->create();

    expect($report->unit_id)->toBe($program->unit_id)
        ->and($note->unit_id)->toBe($program->unit_id)
        ->and($note->severity)->toBe(MonitoringSeverity::Info)
        ->and($programAttachment->unit_id)->toBe($program->unit_id)
        ->and($programAttachment->disk)->toBe('local')
        ->and($programAttachment->visibility)->toBe(AttachmentVisibility::Private)
        ->and($programAttachment->isPrivate())->toBeTrue()
        ->and($reportAttachment->unit_id)->toBe($program->unit_id)
        ->and($program->attachments)->toHaveCount(1)
        ->and($report->attachments)->toHaveCount(1);
});

test('proker yang memiliki tahapan, laporan, atau catatan pemantauan tidak bisa dihapus permanen', function () {
    $withStage = Program::factory()->create();
    ProgramStage::factory()->for($withStage)->create();

    $withReport = Program::factory()->create();
    ActivityReport::factory()->for($withReport)->create();

    $withNote = Program::factory()->create();
    MonitoringNote::factory()->for($withNote)->create();

    expect(fn () => $withStage->delete())->toThrow(QueryException::class)
        ->and(fn () => $withReport->delete())->toThrow(QueryException::class)
        ->and(fn () => $withNote->delete())->toThrow(QueryException::class);
});

test('kolom sensitif proker, laporan, dan lampiran terlindungi dari mass assignment', function () {
    $otherUnit = Unit::factory()->create();
    $otherUser = User::factory()->create();

    $program = Program::factory()->create();
    $program->refresh();
    $originalUnitId = $program->unit_id;
    $originalCreatorId = $program->created_by;

    $program->fill([
        'title' => 'Judul Diperbarui',
        'unit_id' => $otherUnit->id,
        'created_by' => $otherUser->id,
        'approved_by' => $otherUser->id,
        'status' => ProgramStatus::Approved,
        'submitted_at' => now(),
        'approved_at' => now(),
        'review_note' => 'Disetujui paksa',
        'is_public' => true,
    ]);

    expect($program->title)->toBe('Judul Diperbarui')
        ->and($program->unit_id)->toBe($originalUnitId)
        ->and($program->created_by)->toBe($originalCreatorId)
        ->and($program->approved_by)->toBeNull()
        ->and($program->status)->toBe(ProgramStatus::Draft)
        ->and($program->submitted_at)->toBeNull()
        ->and($program->approved_at)->toBeNull()
        ->and($program->review_note)->toBeNull()
        ->and($program->is_public)->toBeFalse();

    $report = ActivityReport::factory()->for($program)->create();
    $report->refresh();
    $originalProgramId = $report->program_id;
    $originalSubmitterId = $report->submitted_by;

    $report->fill([
        'title' => 'Laporan Diperbarui',
        'program_id' => Program::factory()->create()->id,
        'unit_id' => $otherUnit->id,
        'submitted_by' => $otherUser->id,
        'reviewed_by' => $otherUser->id,
        'status' => ActivityReportStatus::Approved,
        'review_note' => 'Disetujui paksa',
        'submitted_at' => now(),
        'reviewed_at' => now(),
    ]);

    expect($report->title)->toBe('Laporan Diperbarui')
        ->and($report->program_id)->toBe($originalProgramId)
        ->and($report->unit_id)->toBe($originalUnitId)
        ->and($report->submitted_by)->toBe($originalSubmitterId)
        ->and($report->reviewed_by)->toBeNull()
        ->and($report->status)->toBe(ActivityReportStatus::Draft)
        ->and($report->review_note)->toBeNull()
        ->and($report->submitted_at)->toBeNull()
        ->and($report->reviewed_at)->toBeNull();

    $attachment = Attachment::factory()->for($program, 'attachable')->create();
    $attachment->refresh();
    $originalPath = $attachment->path;
    $originalUploaderId = $attachment->uploaded_by;
    $originalSize = $attachment->size_bytes;
    $originalChecksum = $attachment->checksum_sha256;

    $attachment->fill([
        'original_name' => 'proposal-final.pdf',
        'category' => AttachmentCategory::Finance,
        'unit_id' => $otherUnit->id,
        'uploaded_by' => $otherUser->id,
        'disk' => 'public',
        'path' => 'hack/evil.php',
        'mime_type' => 'text/x-php',
        'size_bytes' => 1,
        'checksum_sha256' => str_repeat('a', 64),
        'visibility' => AttachmentVisibility::Public,
    ]);

    expect($attachment->original_name)->toBe('proposal-final.pdf')
        ->and($attachment->category)->toBe(AttachmentCategory::Finance)
        ->and($attachment->unit_id)->toBe($originalUnitId)
        ->and($attachment->uploaded_by)->toBe($originalUploaderId)
        ->and($attachment->disk)->toBe('local')
        ->and($attachment->path)->toBe($originalPath)
        ->and($attachment->mime_type)->toBe('application/pdf')
        ->and($attachment->size_bytes)->toBe($originalSize)
        ->and($attachment->checksum_sha256)->toBe($originalChecksum)
        ->and($attachment->visibility)->toBe(AttachmentVisibility::Private);
});
