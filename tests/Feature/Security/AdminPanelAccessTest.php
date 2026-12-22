<?php

use App\Enums\UnitType;
use App\Enums\UserRole;
use App\Models\Unit;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Panel;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('tamu diarahkan ke login admin dan registrasi admin ditutup', function () {
    $this->get('/admin')->assertRedirect('/admin/login');
    $this->get('/admin/login')->assertOk();
    $this->get('/admin/register')->assertNotFound();
});

test('hanya pengguna aktif dengan peran dan cakupan valid yang boleh mengakses panel admin', function () {
    $unit = Unit::factory()->state(['type' => UnitType::Komisariat])->create();

    $superAdmin = User::factory()->superAdmin()->create();
    $adminCabang = User::factory()->adminCabang()->create();
    $pemantau = User::factory()->pemantau()->create();
    $adminKomisariat = User::factory()->adminKomisariat($unit)->create();

    $noRole = User::factory()->create();
    $unassignedKomisariat = User::factory()->create();
    $unassignedKomisariat->forceFill([
        'role' => UserRole::AdminKomisariat,
        'unit_id' => null,
    ])->save();

    $this->actingAs($superAdmin)->get('/admin')->assertOk();
    $this->actingAs($adminCabang)->get('/admin')->assertOk();
    $this->actingAs($pemantau)->get('/admin')->assertOk();
    $this->actingAs($adminKomisariat)->get('/admin')->assertOk();

    $this->actingAs($noRole)->get('/admin')->assertForbidden();
    $this->actingAs($unassignedKomisariat)->get('/admin')->assertForbidden();

    expect($superAdmin->canAccessPanel(Panel::make()->id('lain')))->toBeFalse();
});

test('pengguna nonaktif yang mengakses panel admin langsung dikeluarkan', function () {
    $adminPanel = Filament::getPanel('admin');

    $inactiveAdmin = User::factory()->superAdmin()->inactive()->create();
    $deactivatedOnly = User::factory()->superAdmin()->create();
    $deactivatedOnly->forceFill([
        'is_active' => true,
        'deactivated_at' => now(),
    ])->save();

    expect($inactiveAdmin->canAccessPanel($adminPanel))->toBeFalse()
        ->and($deactivatedOnly->canAccessPanel($adminPanel))->toBeFalse();

    $this->actingAs($inactiveAdmin)
        ->get('/admin')
        ->assertRedirect(route('login'));

    $this->assertGuest();
});
