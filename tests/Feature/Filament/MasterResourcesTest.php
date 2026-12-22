<?php

use App\Enums\UnitType;
use App\Enums\UserRole;
use App\Filament\Resources\Divisions\DivisionResource;
use App\Filament\Resources\Periods\Pages\CreatePeriod;
use App\Filament\Resources\Periods\PeriodResource;
use App\Filament\Resources\Units\Pages\CreateUnit;
use App\Filament\Resources\Units\Pages\ListUnits;
use App\Filament\Resources\Units\UnitResource;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\UserResource;
use App\Models\Division;
use App\Models\Period;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('super admin dapat membuka seluruh halaman master dan membuat unit komisariat', function () {
    $cabang = Unit::factory()->state(['type' => UnitType::Cabang])->create();
    $superAdmin = User::factory()->superAdmin()->create();

    $this->actingAs($superAdmin)->get(UnitResource::getUrl('index'))->assertOk();
    $this->actingAs($superAdmin)->get(PeriodResource::getUrl('index'))->assertOk();
    $this->actingAs($superAdmin)->get(DivisionResource::getUrl('index'))->assertOk();
    $this->actingAs($superAdmin)->get(UserResource::getUrl('index'))->assertOk();

    Livewire::actingAs($superAdmin)
        ->test(CreateUnit::class)
        ->fillForm([
            'type' => UnitType::Komisariat->value,
            'parent_id' => $cabang->id,
            'name' => 'Komisariat Unisda',
            'slug' => 'komisariat-unisda',
            'code' => 'UNISDA',
            'is_active' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $created = Unit::query()->where('slug', 'komisariat-unisda')->firstOrFail();

    expect($created->type)->toBe(UnitType::Komisariat)
        ->and($created->parent_id)->toBe($cabang->id);
});

test('mengaktifkan periode baru otomatis menonaktifkan periode aktif sebelumnya', function () {
    $superAdmin = User::factory()->superAdmin()->create();
    $oldPeriod = Period::factory()->create([
        'name' => '2026-2027',
        'starts_at' => '2026-01-01',
        'ends_at' => '2026-12-31',
        'is_active' => true,
    ]);

    Livewire::actingAs($superAdmin)
        ->test(CreatePeriod::class)
        ->fillForm([
            'name' => '2027-2028',
            'starts_at' => '2027-01-01',
            'ends_at' => '2028-01-01',
            'is_active' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect($oldPeriod->fresh()?->is_active)->toBeFalse()
        ->and(Period::query()->where('is_active', true)->pluck('name')->all())->toBe(['2027-2028']);
});

test('admin komisariat hanya melihat unitnya sendiri dan diblokir dari manajemen akun', function () {
    $cabang = Unit::factory()->state(['type' => UnitType::Cabang])->create();
    $unitA = Unit::factory()->state(['type' => UnitType::Komisariat, 'parent_id' => $cabang->id])->create();
    $unitB = Unit::factory()->state(['type' => UnitType::Komisariat, 'parent_id' => $cabang->id])->create();
    $adminA = User::factory()->adminKomisariat($unitA)->create();

    Livewire::actingAs($adminA)
        ->test(ListUnits::class)
        ->assertCanSeeTableRecords([$unitA])
        ->assertCanNotSeeTableRecords([$unitB, $cabang]);

    $this->actingAs($adminA)->get(PeriodResource::getUrl('index'))->assertOk();
    $this->actingAs($adminA)->get(DivisionResource::getUrl('index'))->assertOk();
    $this->actingAs($adminA)->get(UnitResource::getUrl('create'))->assertForbidden();
    $this->actingAs($adminA)->get(PeriodResource::getUrl('create'))->assertForbidden();
    $this->actingAs($adminA)->get(DivisionResource::getUrl('create'))->assertForbidden();
    $this->actingAs($adminA)->get(UserResource::getUrl('index'))->assertForbidden();
});

test('admin cabang dan pemantau dibatasi sesuai perannya pada data master', function () {
    $division = Division::factory()->create();
    $adminCabang = User::factory()->adminCabang()->create();
    $pemantau = User::factory()->pemantau()->create();

    $this->actingAs($adminCabang)->get(PeriodResource::getUrl('create'))->assertOk();
    $this->actingAs($adminCabang)->get(DivisionResource::getUrl('edit', ['record' => $division]))->assertOk();
    $this->actingAs($adminCabang)->get(UserResource::getUrl('index'))->assertOk();
    $this->actingAs($adminCabang)->get(UnitResource::getUrl('create'))->assertForbidden();
    $this->actingAs($adminCabang)->get(UserResource::getUrl('create'))->assertForbidden();

    $this->actingAs($pemantau)->get(UnitResource::getUrl('index'))->assertOk();
    $this->actingAs($pemantau)->get(PeriodResource::getUrl('index'))->assertOk();
    $this->actingAs($pemantau)->get(DivisionResource::getUrl('index'))->assertOk();
    $this->actingAs($pemantau)->get(UserResource::getUrl('index'))->assertForbidden();
    $this->actingAs($pemantau)->get(PeriodResource::getUrl('create'))->assertForbidden();
    $this->actingAs($pemantau)->get(DivisionResource::getUrl('create'))->assertForbidden();
});

test('pembuatan akun pengurus melalui panel menyimpan role, unit, dan normalisasi email secara aman', function () {
    $cabang = Unit::factory()->state(['type' => UnitType::Cabang])->create();
    $komisariat = Unit::factory()->state(['type' => UnitType::Komisariat, 'parent_id' => $cabang->id])->create();
    $superAdmin = User::factory()->superAdmin()->create();

    Livewire::actingAs($superAdmin)
        ->test(CreateUser::class)
        ->fillForm([
            'name' => 'Ketua Komisariat',
            'email' => '  KETUA@HMILamongan.test ',
            'role' => UserRole::AdminKomisariat->value,
            'unit_id' => $cabang->id,
            'is_active' => true,
            'password' => 'Kuat!2026#Lamongan',
            'password_confirmation' => 'Kuat!2026#Lamongan',
        ])
        ->call('create')
        ->assertHasFormErrors(['unit_id']);

    Livewire::actingAs($superAdmin)
        ->test(CreateUser::class)
        ->fillForm([
            'name' => 'Ketua Komisariat',
            'email' => '  KETUA@HMILamongan.test ',
            'role' => UserRole::AdminKomisariat->value,
            'unit_id' => $komisariat->id,
            'is_active' => true,
            'password' => 'Kuat!2026#Lamongan',
            'password_confirmation' => 'Kuat!2026#Lamongan',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $created = User::query()->where('email', 'ketua@hmilamongan.test')->firstOrFail();

    expect($created->role)->toBe(UserRole::AdminKomisariat)
        ->and($created->unit_id)->toBe($komisariat->id)
        ->and($created->is_active)->toBeTrue()
        ->and($created->email_verified_at)->not->toBeNull()
        ->and(Hash::check('Kuat!2026#Lamongan', $created->password))->toBeTrue();
});

test('super admin dapat menonaktifkan akun lain tapi tidak bisa menonaktifkan dirinya sendiri', function () {
    $superAdmin = User::factory()->superAdmin()->create();
    $staff = User::factory()->adminCabang()->create();

    Livewire::actingAs($superAdmin)
        ->test(EditUser::class, ['record' => $superAdmin->getRouteKey()])
        ->fillForm([
            'name' => 'Super Admin Utama',
            'email' => $superAdmin->email,
            'is_active' => false,
            'role' => UserRole::Pemantau->value,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($superAdmin->fresh()?->is_active)->toBeTrue()
        ->and($superAdmin->fresh()?->role)->toBe(UserRole::SuperAdmin);

    Livewire::actingAs($superAdmin)
        ->test(ListUsers::class)
        ->assertTableActionHidden('deactivate', $superAdmin)
        ->callTableAction('deactivate', $staff);

    $staff->refresh();

    expect($staff->is_active)->toBeFalse()
        ->and($staff->deactivated_at)->not->toBeNull();
});
