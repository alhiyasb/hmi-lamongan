<?php

use App\Enums\ProgramStageStatus;
use App\Enums\ProgramStatus;
use App\Enums\UnitType;
use App\Filament\Resources\Programs\Pages\CreateProgram;
use App\Filament\Resources\Programs\Pages\ListPrograms;
use App\Filament\Resources\Programs\Pages\ViewProgram;
use App\Filament\Resources\Programs\ProgramResource;
use App\Filament\Resources\Programs\RelationManagers\StagesRelationManager;
use App\Models\Division;
use App\Models\Period;
use App\Models\Program;
use App\Models\ProgramStage;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('admin komisariat membuat program dan unit_id selalu terkunci ke unitnya sendiri', function () {
    $cabang = Unit::factory()->state(['type' => UnitType::Cabang])->create();
    $unitA = Unit::factory()->state(['type' => UnitType::Komisariat, 'parent_id' => $cabang->id])->create();
    $unitB = Unit::factory()->state(['type' => UnitType::Komisariat, 'parent_id' => $cabang->id])->create();
    $period = Period::factory()->create(['is_active' => true]);
    $division = Division::factory()->create();
    $adminA = User::factory()->adminKomisariat($unitA)->create();

    Livewire::actingAs($adminA)
        ->test(CreateProgram::class)
        ->fillForm([
            'unit_id' => $unitB->id,
            'period_id' => $period->id,
            'division_id' => $division->id,
            'title' => 'Percobaan Lintas Unit',
            'slug' => 'percobaan-lintas-unit',
            'progress_percent' => 0,
            'budget_amount' => 1000000,
            'realized_budget_amount' => 0,
        ])
        ->call('create')
        ->assertHasFormErrors(['unit_id']);

    expect(Program::query()->count())->toBe(0);

    Livewire::actingAs($adminA)
        ->test(CreateProgram::class)
        ->fillForm([
            'period_id' => $period->id,
            'division_id' => $division->id,
            'title' => 'Latihan Kader I',
            'slug' => 'latihan-kader-i',
            'code' => 'LK1-01',
            'progress_percent' => 0,
            'budget_amount' => 5000000,
            'realized_budget_amount' => 0,
            'planned_start_at' => '2026-12-25',
            'planned_end_at' => '2026-12-28',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $created = Program::query()->where('slug', 'latihan-kader-i')->firstOrFail();

    expect($created->unit_id)->toBe($unitA->id)
        ->and($created->created_by)->toBe($adminA->id)
        ->and($created->status)->toBe(ProgramStatus::Draft)
        ->and($created->is_public)->toBeFalse();
});

test('isolasi daftar dan halaman detail program antar komisariat dan pemantau read-only', function () {
    $cabang = Unit::factory()->state(['type' => UnitType::Cabang])->create();
    $unitA = Unit::factory()->state(['type' => UnitType::Komisariat, 'parent_id' => $cabang->id])->create();
    $unitB = Unit::factory()->state(['type' => UnitType::Komisariat, 'parent_id' => $cabang->id])->create();
    $period = Period::factory()->create(['is_active' => true]);
    $adminA = User::factory()->adminKomisariat($unitA)->create();
    $adminB = User::factory()->adminKomisariat($unitB)->create();
    $pemantau = User::factory()->pemantau()->create();

    $programA = Program::factory()->create(['unit_id' => $unitA->id, 'period_id' => $period->id, 'created_by' => $adminA->id]);
    $programB = Program::factory()->create(['unit_id' => $unitB->id, 'period_id' => $period->id, 'created_by' => $adminB->id]);

    Livewire::actingAs($adminA)
        ->test(ListPrograms::class)
        ->assertCanSeeTableRecords([$programA])
        ->assertCanNotSeeTableRecords([$programB]);

    $this->actingAs($adminA)->get(ProgramResource::getUrl('view', ['record' => $programA]))->assertOk();
    $this->actingAs($adminA)->get(ProgramResource::getUrl('view', ['record' => $programB]))->assertNotFound();
    $this->actingAs($adminA)->get(ProgramResource::getUrl('edit', ['record' => $programB]))->assertNotFound();

    $this->actingAs($pemantau)->get(ProgramResource::getUrl('index'))->assertOk();
    $this->actingAs($pemantau)->get(ProgramResource::getUrl('view', ['record' => $programA]))->assertOk();
    $this->actingAs($pemantau)->get(ProgramResource::getUrl('view', ['record' => $programB]))->assertOk();
    $this->actingAs($pemantau)->get(ProgramResource::getUrl('create'))->assertForbidden();
    $this->actingAs($pemantau)->get(ProgramResource::getUrl('edit', ['record' => $programA]))->assertForbidden();
});

test('alur pengajuan, revisi, persetujuan, publikasi, dan penyelesaian program berjalan sesuai peran', function () {
    $cabang = Unit::factory()->state(['type' => UnitType::Cabang])->create();
    $unitA = Unit::factory()->state(['type' => UnitType::Komisariat, 'parent_id' => $cabang->id])->create();
    $period = Period::factory()->create(['is_active' => true]);
    $adminA = User::factory()->adminKomisariat($unitA)->create();
    $adminCabang = User::factory()->adminCabang()->create();
    $pemantau = User::factory()->pemantau()->create();

    $program = Program::factory()->create([
        'unit_id' => $unitA->id,
        'period_id' => $period->id,
        'created_by' => $adminA->id,
        'status' => ProgramStatus::Draft,
        'is_public' => false,
    ]);

    Livewire::actingAs($adminA)
        ->test(ListPrograms::class)
        ->assertTableActionHidden('approve', $program)
        ->assertTableActionHidden('toggle_public', $program)
        ->callTableAction('submit', $program);

    expect($program->fresh()?->status)->toBe(ProgramStatus::Submitted)
        ->and($program->fresh()?->submitted_at)->not->toBeNull();

    Livewire::actingAs($pemantau)
        ->test(ViewProgram::class, ['record' => $program->getRouteKey()])
        ->assertActionHidden('approve')
        ->assertActionHidden('request_revision')
        ->assertActionHidden('submit')
        ->assertActionHidden('toggle_public');

    Livewire::actingAs($adminCabang)
        ->test(ViewProgram::class, ['record' => $program->getRouteKey()])
        ->callAction('request_revision', data: ['review_note' => 'Lengkapi rincian anggaran.'])
        ->assertHasNoActionErrors();

    expect($program->fresh()?->status)->toBe(ProgramStatus::RevisionRequested)
        ->and($program->fresh()?->review_note)->toBe('Lengkapi rincian anggaran.');

    Livewire::actingAs($adminA)
        ->test(ViewProgram::class, ['record' => $program->getRouteKey()])
        ->callAction('submit')
        ->assertHasNoActionErrors();

    Livewire::actingAs($adminCabang)
        ->test(ViewProgram::class, ['record' => $program->getRouteKey()])
        ->callAction('approve', data: ['review_note' => 'Disetujui untuk pelaksanaan.'])
        ->callAction('toggle_public')
        ->assertHasNoActionErrors();

    $approved = $program->fresh();

    expect($approved?->status)->toBe(ProgramStatus::Approved)
        ->and($approved?->approved_by)->toBe($adminCabang->id)
        ->and($approved?->approved_at)->not->toBeNull()
        ->and($approved?->is_public)->toBeTrue();

    Livewire::actingAs($adminA)
        ->test(ViewProgram::class, ['record' => $program->getRouteKey()])
        ->callAction('start')
        ->callAction('complete')
        ->assertHasNoActionErrors();

    $completed = $program->fresh();

    expect($completed?->status)->toBe(ProgramStatus::Completed)
        ->and($completed?->progress_percent)->toBe(100);
});

test('admin komisariat mengelola tahapan dan kolom completed_at terisi otomatis saat selesai', function () {
    $cabang = Unit::factory()->state(['type' => UnitType::Cabang])->create();
    $unitA = Unit::factory()->state(['type' => UnitType::Komisariat, 'parent_id' => $cabang->id])->create();
    $period = Period::factory()->create(['is_active' => true]);
    $adminA = User::factory()->adminKomisariat($unitA)->create();
    $program = Program::factory()->create([
        'unit_id' => $unitA->id,
        'period_id' => $period->id,
        'created_by' => $adminA->id,
    ]);

    Livewire::actingAs($adminA)
        ->test(StagesRelationManager::class, [
            'ownerRecord' => $program,
            'pageClass' => ViewProgram::class,
        ])
        ->callTableAction('create', data: [
            'title' => 'Rapat Pembentukan Panitia',
            'status' => ProgramStageStatus::Completed->value,
            'sort_order' => 1,
            'description' => 'Menyusun panitia pelaksana.',
        ])
        ->assertHasNoTableActionErrors();

    $stage = ProgramStage::query()->where('program_id', $program->id)->firstOrFail();

    expect($stage->status)->toBe(ProgramStageStatus::Completed)
        ->and($stage->completed_at)->not->toBeNull()
        ->and($stage->completed_by)->toBe($adminA->id);

    Livewire::actingAs($adminA)
        ->test(StagesRelationManager::class, [
            'ownerRecord' => $program,
            'pageClass' => ViewProgram::class,
        ])
        ->callTableAction('edit', $stage, data: [
            'title' => 'Rapat Pembentukan Panitia',
            'status' => ProgramStageStatus::InProgress->value,
            'sort_order' => 1,
            'description' => 'Revisi susunan panitia.',
        ])
        ->assertHasNoTableActionErrors();

    $reopened = $stage->fresh();

    expect($reopened?->status)->toBe(ProgramStageStatus::InProgress)
        ->and($reopened?->completed_at)->toBeNull()
        ->and($reopened?->completed_by)->toBeNull();

    $pemantau = User::factory()->pemantau()->create();

    Livewire::actingAs($pemantau)
        ->test(StagesRelationManager::class, [
            'ownerRecord' => $program,
            'pageClass' => ViewProgram::class,
        ])
        ->assertTableActionHidden('create')
        ->assertTableActionHidden('edit', $reopened)
        ->assertTableActionHidden('delete', $reopened);
});
