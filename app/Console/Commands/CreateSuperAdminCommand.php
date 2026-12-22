<?php

namespace App\Console\Commands;

use App\Enums\UnitType;
use App\Enums\UserRole;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class CreateSuperAdminCommand extends Command
{
    protected $signature = 'hmi:create-super-admin';

    protected $description = 'Buat akun Super Admin pertama secara interaktif dan aman';

    public function handle(): int
    {
        $rawName = $this->ask('Nama lengkap');
        $rawEmail = $this->ask('Email');
        $rawPassword = $this->secret('Password (min. 12 karakter, kombinasi huruf besar/kecil, angka, simbol)');
        $rawConfirmation = $this->secret('Konfirmasi password');

        $name = is_string($rawName) ? trim($rawName) : '';
        $email = is_string($rawEmail) ? Str::lower(trim($rawEmail)) : '';
        $password = is_string($rawPassword) ? $rawPassword : '';
        $passwordConfirmation = is_string($rawConfirmation) ? $rawConfirmation : '';

        $passwordRule = Password::min(12)
            ->mixedCase()
            ->letters()
            ->numbers()
            ->symbols();

        if (app()->isProduction()) {
            $passwordRule->uncompromised();
        }

        $validator = Validator::make(
            [
                'name' => $name,
                'email' => $email,
                'password' => $password,
                'password_confirmation' => $passwordConfirmation,
            ],
            [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
                'password' => ['required', 'string', 'confirmed', $passwordRule],
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $cabang = Unit::query()->where('type', UnitType::Cabang)->first();

        $user = new User;
        $user->forceFill([
            'unit_id' => $cabang instanceof Unit ? $cabang->id : null,
            'role' => UserRole::SuperAdmin,
            'name' => $name,
            'email' => $email,
            'email_verified_at' => now(),
            'password' => $password,
            'is_active' => true,
            'deactivated_at' => null,
        ])->save();

        $this->info("Super Admin berhasil dibuat untuk {$user->email}.");

        return self::SUCCESS;
    }
}
