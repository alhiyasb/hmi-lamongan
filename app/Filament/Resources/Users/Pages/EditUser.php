<?php

namespace App\Filament\Resources\Users\Pages;

use App\Enums\UnitType;
use App\Enums\UserRole;
use App\Filament\Resources\Users\UserResource;
use App\Models\Unit;
use App\Models\User;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $actor = auth()->user();
        abort_unless($record instanceof User && $actor instanceof User && $actor->can('update', $record), 403);

        $isSelf = $actor->is($record);

        $rawName = $data['name'] ?? $record->name;
        $rawEmail = $data['email'] ?? $record->email;
        $rawRole = $isSelf ? $record->role : ($data['role'] ?? $record->role);
        $rawUnitId = array_key_exists('unit_id', $data) ? $data['unit_id'] : $record->unit_id;
        $isActive = $isSelf ? $record->is_active : (bool) ($data['is_active'] ?? $record->is_active);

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

        $attributes = [
            'name' => is_string($rawName) ? trim($rawName) : $record->name,
            'email' => is_string($rawEmail) ? Str::lower(trim($rawEmail)) : $record->email,
            'role' => $role,
            'unit_id' => $unitId,
            'is_active' => $isActive,
            'deactivated_at' => $isSelf
                ? $record->deactivated_at
                : ($isActive ? null : ($record->deactivated_at ?? now())),
        ];

        $rawPassword = $data['password'] ?? null;
        if (is_string($rawPassword) && $rawPassword !== '') {
            $attributes['password'] = $rawPassword;
        }

        $record->forceFill($attributes)->save();

        return $record;
    }
}
