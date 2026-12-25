<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AdminKomisariatSeeder extends Seeder
{
    public function run(): void
    {
        $komisariats = [
            [
                'unit_id' => 2,
                'unit_name' => 'Komisariat Mbah Lamong',
                'admin_name' => 'Admin Komisariat Mbah Lamong',
                'email' => 'mbahlamong@hmilamongan.or.id',
                'password' => 'mbahlamong321',
            ],
            [
                'unit_id' => 3,
                'unit_name' => 'Komisariat Agrobis',
                'admin_name' => 'Admin Komisariat Agrobis',
                'email' => 'agrobis@hmilamongan.or.id',
                'password' => 'agrobis321',
            ],
            [
                'unit_id' => 4,
                'unit_name' => 'Komisariat Bilfath',
                'admin_name' => 'Admin Komisariat Bilfath',
                'email' => 'bilfath@hmilamongan.or.id',
                'password' => 'bilfath321',
            ],
            [
                'unit_id' => 5,
                'unit_name' => 'Komisariat Unisda',
                'admin_name' => 'Admin Komisariat Unisda',
                'email' => 'unisda@hmilamongan.or.id',
                'password' => 'unisda321',
            ],
        ];

        $komisariatType = Unit::find(2)?->type ?? 'komisariat';

        foreach ($komisariats as $data) {
            // Update nama & slug unit yang sudah ada (id 2,3,4) atau buat baru (id 5)
            $unit = Unit::updateOrCreate(
                ['id' => $data['unit_id']],
                [
                    'name' => $data['unit_name'],
                    'slug' => Str::slug($data['unit_name']),
                    'type' => $komisariatType,
                ]
            );

            // Buat / perbarui akun admin komisariat
            User::updateOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['admin_name'],
                    'password' => Hash::make($data['password']),
                    'role' => UserRole::AdminKomisariat,
                    'unit_id' => $unit->id,
                    'is_active' => true,
                    'deactivated_at' => null,
                ]
            );
        }
    }
}