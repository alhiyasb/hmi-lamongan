<?php

use App\Enums\UnitType;
use App\Models\Division;
use App\Models\Period;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('seeder organisasi membuat struktur awal tanpa membuat akun pengguna default', function () {
    $this->seed(DatabaseSeeder::class);

    $cabang = Unit::query()->where('slug', 'hmi-cabang-lamongan')->firstOrFail();

    expect($cabang->type)->toBe(UnitType::Cabang)
        ->and($cabang->is_active)->toBeTrue()
        ->and(Unit::query()->where('type', UnitType::Komisariat)->where('parent_id', $cabang->id)->count())->toBe(3)
        ->and(Period::query()->active()->where('name', '2026-2027')->count())->toBe(1)
        ->and(Division::query()->active()->count())->toBe(6)
        ->and(User::query()->count())->toBe(0);
});

test('seeder organisasi bersifat idempoten saat dijalankan berulang kali', function () {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    expect(Unit::query()->count())->toBe(4)
        ->and(Period::query()->count())->toBe(1)
        ->and(Division::query()->count())->toBe(6)
        ->and(User::query()->count())->toBe(0);
});
