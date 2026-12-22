<?php

use App\Enums\ActivityReportStatus;
use App\Enums\UnitType;
use App\Filament\Resources\ActivityReports\ActivityReportResource;
use App\Filament\Resources\ActivityReports\Pages\CreateActivityReport;
use App\Filament\Resources\ActivityReports\Pages\ListActivityReports;
use App\Filament\Resources\ActivityReports\Pages\ViewActivityReport;
use App\Models\ActivityReport;
use App\Models\Period;
use App\Models\Program;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('admin komisariat membuat laporan dan menolak program lintas unit', function () {
    $cabang = Unit::factory()->state(['type' => UnitType::Cabang])->create();
    $unitA = Unit::factory()->state(['type' => UnitType::Komisariat, 'parent_id' => $cabang->id])->create();
    $unitB = Unit::factory()->state(['type' => UnitType::Komisariat, 'parent_id' => $cabang->id])->create();
    $period = Period::factory()->create(['is_active' => true]);
    $adminA = User::factory()->adminKomisariat($unitA)->create();
    $adminB = User::factory()->adminKomisariat($unitB)->create();

    $programA = Program::factory()->create(['unit_id' => $unitA->id, 'period_id' => $period->id, 'created_by' => $adminA->id]);
    $programB = Program::factory()->create(['unit_id' => $unitB->id, 'period_id' => $period->id, 'created_by' => $adminB->id]);

    Livewire::actingAs($adminA)
        ->test(CreateActivityReport::class)
        ->fillForm([
            'program_id' => $programB->id,
            'title' => 'Laporan Lintas Unit',
            'activity_date' => '2026-12-20',
            'participants_count' => 30,
            'budget_spent' => 500000,
            'summary' => 'Tidak boleh tersimpan.',
        ])
        ->call('create')
        ->assertHasFormErrors(['program_id']);

    expect(ActivityReport::query()->count())->toBe(0);

    Livewire::actingAs($adminA)
        ->test(CreateActivityReport::class)
        ->fillForm([
            'program_id' => $programA->id,
            'title' => 'Laporan Diskusi Kader',
            'activity_date' => '2026-12-21',
            'location' => 'Sekretariat HMI',
            'participants_count' => 45,
            'budget_spent' => 750000,
            'summary' => 'Kegiatan berjalan lancar.',
            'outcomes' => 'Resume diskusi tersusun.',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $created = ActivityReport::query()->where('title', 'Laporan Diskusi Kader')->firstOrFail();

    expect($created->program_id)->toBe($programA->id)
        ->and($created->unit_id)->toBe($unitA->id)
        ->and($created->submitted_by)->toBe($adminA->id)
        ->and($created->status)->toBe(ActivityReportStatus::Draft);
});

test('isolasi daftar dan halaman laporan antar komisariat serta pemantau read-only', function () {
    $cabang = Unit::factory()->state(['type' => UnitType::Cabang])->create();
    $unitA = Unit::factory()->state(['type' => UnitType::Komisariat, 'parent_id' => $cabang->id])->create();
    $unitB = Unit::factory()->state(['type' => UnitType::Komisariat, 'parent_id' => $cabang->id])->create();
    $period = Period::factory()->create(['is_active' => true]);
    $adminA = User::factory()->adminKomisariat($unitA)->create();
    $adminB = User::factory()->adminKomisariat($unitB)->create();
    $pemantau = User::factory()->pemantau()->create();

    $programA = Program::factory()->create(['unit_id' => $unitA->id, 'period_id' => $period->id, 'created_by' => $adminA->id]);
    $programB = Program::factory()->create(['unit_id' => $unitB->id, 'period_id' => $period->id, 'created_by' => $adminB->id]);

    $reportA = ActivityReport::factory()->create(['program_id' => $programA->id, 'unit_id' => $unitA->id, 'submitted_by' => $adminA->id]);
    $reportB = ActivityReport::factory()->create(['program_id' => $programB->id, 'unit_id' => $unitB->id, 'submitted_by' => $adminB->id]);

    Livewire::actingAs($adminA)
        ->test(ListActivityReports::class)
        ->assertCanSeeTableRecords([$reportA])
        ->assertCanNotSeeTableRecords([$reportB]);

    $this->actingAs($adminA)->get(ActivityReportResource::getUrl('view', ['record' => $reportA]))->assertOk();
    $this->actingAs($adminA)->get(ActivityReportResource::getUrl('view', ['record' => $reportB]))->assertNotFound();
    $this->actingAs($adminA)->get(ActivityReportResource::getUrl('edit', ['record' => $reportB]))->assertNotFound();

    $this->actingAs($pemantau)->get(ActivityReportResource::getUrl('index'))->assertOk();
    $this->actingAs($pemantau)->get(ActivityReportResource::getUrl('view', ['record' => $reportA]))->assertOk();
    $this->actingAs($pemantau)->get(ActivityReportResource::getUrl('view', ['record' => $reportB]))->assertOk();
    $this->actingAs($pemantau)->get(ActivityReportResource::getUrl('create'))->assertForbidden();
    $this->actingAs($pemantau)->get(ActivityReportResource::getUrl('edit', ['record' => $reportA]))->assertForbidden();
});

test('alur pengajuan, revisi, dan persetujuan laporan berjalan sesuai peran', function () {
    $cabang = Unit::factory()->state(['type' => UnitType::Cabang])->create();
    $unitA = Unit::factory()->state(['type' => UnitType::Komisariat, 'parent_id' => $cabang->id])->create();
    $period = Period::factory()->create(['is_active' => true]);
    $adminA = User::factory()->adminKomisariat($unitA)->create();
    $adminCabang = User::factory()->adminCabang()->create();
    $pemantau = User::factory()->pemantau()->create();

    $program = Program::factory()->create(['unit_id' => $unitA->id, 'period_id' => $period->id, 'created_by' => $adminA->id]);
    $report = ActivityReport::factory()->create([
        'program_id' => $program->id,
        'unit_id' => $unitA->id,
        'submitted_by' => $adminA->id,
        'status' => ActivityReportStatus::Draft,
    ]);

    Livewire::actingAs($adminA)
        ->test(ListActivityReports::class)
        ->assertTableActionHidden('approve', $report)
        ->assertTableActionHidden('request_revision', $report)
        ->callTableAction('submit', $report);

    expect($report->fresh()?->status)->toBe(ActivityReportStatus::Submitted)
        ->and($report->fresh()?->submitted_at)->not->toBeNull();

    Livewire::actingAs($pemantau)
        ->test(ViewActivityReport::class, ['record' => $report->getRouteKey()])
        ->assertActionHidden('submit')
        ->assertActionHidden('approve')
        ->assertActionHidden('request_revision');

    Livewire::actingAs($adminCabang)
        ->test(ViewActivityReport::class, ['record' => $report->getRouteKey()])
        ->callAction('request_revision', data: ['review_note' => 'Tambahkan dokumentasi daftar hadir.'])
        ->assertHasNoActionErrors();

    expect($report->fresh()?->status)->toBe(ActivityReportStatus::RevisionRequested)
        ->and($report->fresh()?->review_note)->toBe('Tambahkan dokumentasi daftar hadir.');

    Livewire::actingAs($adminA)
        ->test(ViewActivityReport::class, ['record' => $report->getRouteKey()])
        ->callAction('submit')
        ->assertHasNoActionErrors();

    Livewire::actingAs($adminCabang)
        ->test(ViewActivityReport::class, ['record' => $report->getRouteKey()])
        ->callAction('approve', data: ['review_note' => 'Laporan lengkap.'])
        ->assertHasNoActionErrors();

    $approved = $report->fresh();

    expect($approved?->status)->toBe(ActivityReportStatus::Approved)
        ->and($approved?->reviewed_by)->toBe($adminCabang->id)
        ->and($approved?->reviewed_at)->not->toBeNull()
        ->and($approved?->review_note)->toBe('Laporan lengkap.');
});
