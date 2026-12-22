<?php

use App\Enums\UnitType;
use App\Enums\UserRole;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('kolom role user terlindungi dari mass assignment', function () {
    $user = User::factory()->create();

    $user->fill([
        'name' => 'Nama Baru',
        'role' => UserRole::SuperAdmin,
    ]);

    expect($user->name)->toBe('Nama Baru')
        ->and($user->role)->toBeNull();
});

test('helper peran dan cakupan unit bersifat fail-closed', function () {
    $unitA = Unit::factory()->state(['type' => UnitType::Komisariat])->create();
    $unitB = Unit::factory()->state(['type' => UnitType::Komisariat])->create();

    $noRole = User::factory()->create();
    $unassignedKomisariat = User::factory()->create();
    $unassignedKomisariat->forceFill(['role' => UserRole::AdminKomisariat, 'unit_id' => null])->save();

    $komisariatA = User::factory()->adminKomisariat($unitA)->create();
    $pemantau = User::factory()->pemantau()->create();
    $adminCabang = User::factory()->adminCabang()->create();
    $inactiveSuperAdmin = User::factory()->superAdmin()->inactive()->create();

    expect($noRole->canViewUnit($unitA->id))->toBeFalse()
        ->and($noRole->canManageUnit($unitA->id))->toBeFalse()
        ->and($unassignedKomisariat->canViewUnit($unitA->id))->toBeFalse()
        ->and($unassignedKomisariat->canManageUnit($unitA->id))->toBeFalse()
        ->and($komisariatA->canViewUnit($unitA->id))->toBeTrue()
        ->and($komisariatA->canManageUnit($unitA->id))->toBeTrue()
        ->and($komisariatA->canViewUnit($unitB->id))->toBeFalse()
        ->and($komisariatA->canManageUnit($unitB->id))->toBeFalse()
        ->and($pemantau->canViewUnit($unitA->id))->toBeTrue()
        ->and($pemantau->canManageUnit($unitA->id))->toBeFalse()
        ->and($adminCabang->canViewUnit($unitB->id))->toBeTrue()
        ->and($adminCabang->canManageUnit($unitB->id))->toBeTrue()
        ->and($inactiveSuperAdmin->isSuperAdmin())->toBeFalse()
        ->and($inactiveSuperAdmin->canManageUnit($unitA->id))->toBeFalse();
});

test('akun nonaktif tidak dapat login meski password benar', function () {
    $user = User::factory()->inactive()->create();

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertGuest();
    $response->assertSessionHasErrors('email');
});

test('akun yang memiliki deactivated_at tidak dapat login meski is_active true', function () {
    $user = User::factory()->create();
    $user->forceFill(['is_active' => true, 'deactivated_at' => now()])->save();

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertGuest();
});

test('pengguna yang dinonaktifkan saat sesi aktif langsung dikeluarkan', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('dashboard'))->assertOk();

    $user->forceFill([
        'is_active' => false,
        'deactivated_at' => now(),
    ])->save();

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertRedirect(route('login'));
    $this->assertGuest();
});
