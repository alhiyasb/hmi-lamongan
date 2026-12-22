<?php

use App\Enums\MonitoringSeverity;
use App\Enums\UnitType;
use App\Filament\Resources\MonitoringNotes\MonitoringNoteResource;
use App\Filament\Resources\MonitoringNotes\Pages\CreateMonitoringNote;
use App\Filament\Resources\MonitoringNotes\Pages\ListMonitoringNotes;
use App\Filament\Resources\MonitoringNotes\Pages\ViewMonitoringNote;
use App\Models\ActivityReport;
use App\Models\MonitoringNote;
use App\Models\Period;
use App\Models\Program;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('admin cabang membuat catatan pemantauan dan menolak laporan yang tidak cocok dengan program', function () {
    $cabang = Unit::factory()->state(['type' => UnitType::Cabang])->create();
    $unitA = Unit::factory()->state(['type' => UnitType::Komisariat, 'parent_id' => $cabang->id])->create();
    $unitB = Unit::factory()->state(['type' => UnitType::Komisariat, 'parent_id' => $cabang->id])->create();
    $period = Period::factory()->create(['is_active' => true]);
    $adminCabang = User::factory()->adminCabang()->create();
    $adminA = User::factory()->adminKomisariat($unitA)->create();
    $adminB = User::factory()->adminKomisariat($unitB)->create();

    $programA = Program::factory()->create(['unit_id' => $unitA->id, 'period_id' => $period->id, 'created_by' => $adminA->id]);
    $programB = Program::factory()->create(['unit_id' => $unitB->id, 'period_id' => $period->id, 'created_by' => $adminB->id]);
    $reportA = ActivityReport::factory()->create(['program_id' => $programA->id, 'unit_id' => $unitA->id, 'submitted_by' => $adminA->id]);
    $reportB = ActivityReport::factory()->create(['program_id' => $programB->id, 'unit_id' => $unitB->id, 'submitted_by' => $adminB->id]);

    Livewire::actingAs($adminCabang)
        ->test(CreateMonitoringNote::class)
        ->fillForm([
            'program_id' => $programA->id,
            'activity_report_id' => $reportB->id,
            'severity' => MonitoringSeverity::Warning->value,
            'follow_up_required' => true,
            'note' => 'Laporan lintas program.',
        ])
        ->call('create')
        ->assertHasFormErrors(['activity_report_id']);

    expect(MonitoringNote::query()->count())->toBe(0);

    Livewire::actingAs($adminCabang)
        ->test(CreateMonitoringNote::class)
        ->fillForm([
            'program_id' => $programA->id,
            'activity_report_id' => $reportA->id,
            'severity' => MonitoringSeverity::Critical->value,
            'follow_up_required' => true,
            'due_date' => '2026-12-30',
            'note' => 'Perlu verifikasi ulang nota kegiatan.',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $created = MonitoringNote::query()->firstOrFail();

    expect($created->program_id)->toBe($programA->id)
        ->and($created->activity_report_id)->toBe($reportA->id)
        ->and($created->unit_id)->toBe($unitA->id)
        ->and($created->author_id)->toBe($adminCabang->id)
        ->and($created->severity)->toBe(MonitoringSeverity::Critical)
        ->and($created->follow_up_required)->toBeTrue();
});

test('isolasi baca catatan pemantauan serta larangan tulis bagi komisariat dan pemantau', function () {
    $cabang = Unit::factory()->state(['type' => UnitType::Cabang])->create();
    $unitA = Unit::factory()->state(['type' => UnitType::Komisariat, 'parent_id' => $cabang->id])->create();
    $unitB = Unit::factory()->state(['type' => UnitType::Komisariat, 'parent_id' => $cabang->id])->create();
    $period = Period::factory()->create(['is_active' => true]);
    $adminCabang = User::factory()->adminCabang()->create();
    $adminA = User::factory()->adminKomisariat($unitA)->create();
    $adminB = User::factory()->adminKomisariat($unitB)->create();
    $pemantau = User::factory()->pemantau()->create();

    $programA = Program::factory()->create(['unit_id' => $unitA->id, 'period_id' => $period->id, 'created_by' => $adminA->id]);
    $programB = Program::factory()->create(['unit_id' => $unitB->id, 'period_id' => $period->id, 'created_by' => $adminB->id]);
    $noteA = MonitoringNote::factory()->create(['program_id' => $programA->id, 'unit_id' => $unitA->id, 'author_id' => $adminCabang->id]);
    $noteB = MonitoringNote::factory()->create(['program_id' => $programB->id, 'unit_id' => $unitB->id, 'author_id' => $adminCabang->id]);

    Livewire::actingAs($adminA)
        ->test(ListMonitoringNotes::class)
        ->assertCanSeeTableRecords([$noteA])
        ->assertCanNotSeeTableRecords([$noteB])
        ->assertTableActionHidden('resolve', $noteA);

    $this->actingAs($adminA)->get(MonitoringNoteResource::getUrl('view', ['record' => $noteA]))->assertOk();
    $this->actingAs($adminA)->get(MonitoringNoteResource::getUrl('view', ['record' => $noteB]))->assertNotFound();
    $this->actingAs($adminA)->get(MonitoringNoteResource::getUrl('create'))->assertForbidden();
    $this->actingAs($adminA)->get(MonitoringNoteResource::getUrl('edit', ['record' => $noteA]))->assertForbidden();

    $this->actingAs($pemantau)->get(MonitoringNoteResource::getUrl('index'))->assertOk();
    $this->actingAs($pemantau)->get(MonitoringNoteResource::getUrl('view', ['record' => $noteB]))->assertOk();
    $this->actingAs($pemantau)->get(MonitoringNoteResource::getUrl('create'))->assertForbidden();
    $this->actingAs($pemantau)->get(MonitoringNoteResource::getUrl('edit', ['record' => $noteA]))->assertForbidden();

    Livewire::actingAs($adminCabang)
        ->test(ViewMonitoringNote::class, ['record' => $noteA->getRouteKey()])
        ->callAction('resolve')
        ->assertHasNoActionErrors();

    expect($noteA->fresh()?->resolved_at)->not->toBeNull()
        ->and($noteA->fresh()?->resolved_by)->toBe($adminCabang->id);

    Livewire::actingAs($adminCabang)
        ->test(ViewMonitoringNote::class, ['record' => $noteA->getRouteKey()])
        ->callAction('reopen')
        ->assertHasNoActionErrors();

    expect($noteA->fresh()?->resolved_at)->toBeNull()
        ->and($noteA->fresh()?->resolved_by)->toBeNull();
});
