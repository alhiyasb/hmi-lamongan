<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class PengurusSeeder extends Seeder
{
    public function run(): void
    {
        $emailDomain = 'hmi-lamongan.or.id';

        $komisariats = [
            'Mbah Lamong' => 'mbahlamong',
            'Agrobis' => 'agrobis',
            'Bilfath' => 'bilfath',
            'Unisda' => 'unisda',
        ];

        $jabatanList = [
            // Pengurus Inti
            'ketum' => 'Ketua Umum',
            'sekum' => 'Sekretaris Umum',
            'bendum' => 'Bendahara Umum',

            // Ketua Bidang
            'kabid.pppa' => 'Ketua Bidang Penelitian, Pengembangan dan Pembinaan Anggota',
            'kabid.ptkp' => 'Ketua Bidang Perguruan Tinggi, Kemahasiswaan dan Kepemudaan',
            'kabid.kpp' => 'Ketua Bidang Kewirausahaan dan Pengembangan Profesi',
            'kabid.pp' => 'Ketua Bidang Pemberdayaan Perempuan',

            // Wakil Sekretaris Umum
            'wasekum.pppa' => 'Wakil Sekretaris Umum Bidang PPPA',
            'wasekum.ptkp' => 'Wakil Sekretaris Umum Bidang PTKP',
            'wasekum.kpp' => 'Wakil Sekretaris Umum Bidang KPP',
            'wasekum.pp' => 'Wakil Sekretaris Umum Bidang Pemberdayaan Perempuan',

            // Departemen
            'dept.kajian-pp' => 'Departemen Kajian Keperempuanan',
            'dept.litbang' => 'Departemen Penelitian dan Pengembangan',
            'dept.pa' => 'Departemen Pemberdayaan Anggota',
            'dept.diklat' => 'Departemen Diklat',
            'dept.ptk' => 'Departemen Perguruan Tinggi dan Kemahasiswaan',
            'dept.kepemudaan' => 'Departemen Kepemudaan',
            'dept.kewirausahaan' => 'Departemen Kewirausahaan',
            'dept.profesi' => 'Departemen Pengembangan Profesi',
            'dept.psdm' => 'Departemen Pengembangan Sumber Daya Mahasiswa',
            'dept.psdp' => 'Departemen Pembangunan Sumber Daya Perempuan',
        ];

        $defaultPassword = Hash::make('hmi12345');

        foreach ($komisariats as $keyword => $slug) {
            $unit = Unit::where('name', 'like', "%{$keyword}%")->first();

            if (! $unit) {
                $this->command->warn("Unit {$keyword} tidak ditemukan, dilewati.");
                continue;
            }

            foreach ($jabatanList as $kode => $namaJabatan) {
                $email = "{$kode}.{$slug}@{$emailDomain}";

                User::updateOrCreate(
                    ['email' => $email],
                    [
                        'name' => "{$namaJabatan} - {$keyword}",
                        'password' => $defaultPassword,
                        'role' => UserRole::Pengurus,
                        'unit_id' => $unit->id,
                    ]
                );
            }
        }

        $this->command->info("Selesai! Seluruh akun pengurus 4 komisariat berhasil dibuat dengan domain @{$emailDomain} (password default: hmi12345).");
    }
}