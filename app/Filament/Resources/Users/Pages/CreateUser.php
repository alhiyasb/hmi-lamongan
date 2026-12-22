<?php

namespace App\Filament\Resources\Users\Pages;

use App\Enums\UnitType;
use App\Enums\UserRole;
use App\Filament\Resources\Users\UserResource;
use App\Models\Unit;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $actor = auth()->user();
        abort_unless($actor instanceof User && $actor->can('create', User::class), 403);

        $rawName = $data['name'] ?? '';
        $rawEmail = $data['email'] ?? '';
        $rawPassword = $data['password'] ?? '';
        $rawRole = $data['role'] ?? null;
        $rawUnitId = $data['unit_id'] ?? null;
        $isActive = (bool) ($data['is_active'] ?? true);

        $role = $rawRole instanceof UserRole
            ? $rawRole
            : (is_string($rawRole) ? UserRole::tryFrom($rawRole) : null);

        if (! $role instanceof UserRole) {
            throw ValidationException::withMessages(['role' => 'Peran tidak valid.']);
        }

        $unitId = is_numeric($rawUnitId) ? (int) $rawUnitId : null;

        if ($role === UserRole::AdminKomisariat) {
            $validKomisariat = $unitId !== null && Unit::query()
                ->whereKey($unitId)
                ->where('type', UnitType::Komisariat)
                ->exists();

            if (! $validKomisariat) {
                throw ValidationException::withMessages([
                    'unit_id' => 'Admin Komisariat wajib ditautkan ke unit bertipe Komisariat.',
                ]);
            }
        }

        $user = new User;
        $user->forceFill([
            'name' => is_string($rawName) ? trim($rawName) : '',
            'email' => is_string($rawEmail) ? Str::lower(trim($rawEmail)) : '',
            'password' => is_string($rawPassword) ? $rawPassword : '',
            'role' => $role,
            'unit_id' => $unitId,
            'email_verified_at' => now(),
            'is_active' => $isActive,
            'deactivated_at' => $isActive ? null : now(),
        ])->save();

        return $user;
    }
}
