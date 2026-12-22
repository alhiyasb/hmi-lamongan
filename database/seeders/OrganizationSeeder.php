<?php

namespace Database\Seeders;

use App\Enums\UnitType;
use App\Models\Division;
use App\Models\Period;
use App\Models\Unit;
use Illuminate\Database\Seeder;

class OrganizationSeeder extends Seeder
{
    /**
     * Isi data awal struktur organisasi HMI Cabang Lamongan (idempoten).
     * Nama komisariat & bidang di bawah ini adalah contoh awal dan dapat
     * disesuaikan nanti melalui panel admin.
     */
    public function run(): void
    {
        $cabang = Unit::query()->updateOrCreate(
            ['slug' => 'hmi-cabang-lamongan'],
            [
                'parent_id' => null,
                'type' => UnitType::Cabang,
                'name' => 'HMI Cabang Lamongan',
                'code' => 'CAB-LMG',
                'description' => 'Data awal pengurus cabang. Silakan lengkapi profil, alamat, dan kontak melalui panel admin.',
                'is_active' => true,
            ],
        );

        $komisariatList = [
            [
                'name' => 'Komisariat Contoh 1',
                'slug' => 'komisariat-contoh-1',
                'code' => 'KOM-01',
                'description' => 'Data contoh komisariat — ganti dengan nama resmi melalui panel admin.',
            ],
            [
                'name' => 'Komisariat Contoh 2',
                'slug' => 'komisariat-contoh-2',
                'code' => 'KOM-02',
                'description' => 'Data contoh komisariat — ganti dengan nama resmi melalui panel admin.',
            ],
            [
                'name' => 'Komisariat Contoh 3',
                'slug' => 'komisariat-contoh-3',
                'code' => 'KOM-03',
                'description' => 'Data contoh komisariat — ganti dengan nama resmi melalui panel admin.',
            ],
        ];

        foreach ($komisariatList as $komisariat) {
            Unit::query()->updateOrCreate(
                ['slug' => $komisariat['slug']],
                [
                    'parent_id' => $cabang->id,
                    'type' => UnitType::Komisariat,
                    'name' => $komisariat['name'],
                    'code' => $komisariat['code'],
                    'description' => $komisariat['description'],
                    'is_active' => true,
                ],
            );
        }

        Period::query()->updateOrCreate(
            ['name' => '2026-2027'],
            [
                'starts_at' => '2026-07-01',
                'ends_at' => '2027-06-30',
                'is_active' => true,
            ],
        );

        $divisions = [
            ['name' => 'Pembinaan Anggota', 'slug' => 'pembinaan-anggota', 'code' => 'PA', 'sort_order' => 1],
            ['name' => 'Pembinaan Aparat Organisasi', 'slug' => 'pembinaan-aparat-organisasi', 'code' => 'PAO', 'sort_order' => 2],
            ['name' => 'Perguruan Tinggi, Kemahasiswaan, dan Pemuda', 'slug' => 'ptkp', 'code' => 'PTKP', 'sort_order' => 3],
            ['name' => 'Kewirausahaan dan Pengembangan Profesi', 'slug' => 'kpp', 'code' => 'KPP', 'sort_order' => 4],
            ['name' => 'Pemberdayaan Perempuan', 'slug' => 'pemberdayaan-perempuan', 'code' => 'PP', 'sort_order' => 5],
            ['name' => 'Informasi dan Komunikasi', 'slug' => 'informasi-dan-komunikasi', 'code' => 'INFOKOM', 'sort_order' => 6],
        ];

        foreach ($divisions as $division) {
            Division::query()->updateOrCreate(
                ['slug' => $division['slug']],
                [
                    'name' => $division['name'],
                    'code' => $division['code'],
                    'description' => 'Data awal bidang — sesuaikan jika diperlukan.',
                    'sort_order' => $division['sort_order'],
                    'is_active' => true,
                ],
            );
        }
    }
}
