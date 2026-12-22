<?php

use App\Enums\UnitType;
use App\Models\Division;
use App\Models\Period;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('cabang dan komisariat terhubung lewat relasi induk anak pada satu tabel units', function () {
    $cabang = Unit::factory()->cabang()->create();
    $komisariat = Unit::factory()->create(['parent_id' => $cabang->id]);

    expect($cabang->isCabang())->toBeTrue()
        ->and($komisariat->isKomisariat())->toBeTrue()
        ->and($komisariat->type)->toBe(UnitType::Komisariat)
        ->and($komisariat->parent?->is($cabang))->toBeTrue()
        ->and($cabang->children)->toHaveCount(1)
        ->and($cabang->children->first()?->is($komisariat))->toBeTrue();
});

test('unit dengan komisariat atau pengguna tidak bisa dihapus permanen', function () {
    $cabang = Unit::factory()->cabang()->create();
    $komisariat = Unit::factory()->create(['parent_id' => $cabang->id]);

    $user = User::factory()->create();
    $user->forceFill(['unit_id' => $komisariat->id])->save();

    expect(fn () => $cabang->delete())->toThrow(QueryException::class)
        ->and(fn () => $komisariat->delete())->toThrow(QueryException::class);
});

test('kolom unit_id, is_active, dan deactivated_at user terlindungi dari mass assignment', function () {
    $unit = Unit::factory()->create();
    $user = User::factory()->create();
    $user->refresh();

    $user->fill([
        'name' => 'Nama Baru',
        'unit_id' => $unit->id,
        'is_active' => false,
        'deactivated_at' => now(),
    ]);

    expect($user->name)->toBe('Nama Baru')
        ->and($user->unit_id)->toBeNull()
        ->and($user->is_active)->toBeTrue()
        ->and($user->deactivated_at)->toBeNull();
});

test('scope active menyaring unit, periode, dan bidang yang aktif saja', function () {
    Unit::factory()->create(['is_active' => true]);
    Unit::factory()->inactive()->create();
    Period::factory()->active()->create();
    Period::factory()->create(['is_active' => false]);
    Division::factory()->create(['is_active' => true]);
    Division::factory()->create(['is_active' => false]);

    expect(Unit::query()->active()->count())->toBe(1)
        ->and(Period::query()->active()->count())->toBe(1)
        ->and(Division::query()->active()->count())->toBe(1);
});
