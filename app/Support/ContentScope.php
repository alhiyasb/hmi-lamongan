<?php

namespace App\Support;

use App\Enums\UserRole;
use App\Models\Program;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class ContentScope
{
    public static function resolveUnitId(User $user, mixed $requestedUnitId, ?int $fallbackUnitId = null): int
    {
        if ($user->hasRole(UserRole::SuperAdmin, UserRole::AdminCabang)) {
            $unitId = is_numeric($requestedUnitId) ? (int) $requestedUnitId : $fallbackUnitId;

            if ($unitId === null || ! Unit::query()->whereKey($unitId)->exists()) {
                throw ValidationException::withMessages([
                    'data.unit_id' => 'Unit wajib dipilih dan harus valid.',
                ]);
            }

            return $unitId;
        }

        abort_unless($user->isAdminKomisariat() && $user->unit_id !== null, 403);

        if ($fallbackUnitId !== null && $fallbackUnitId !== $user->unit_id) {
            abort(403);
        }

        return $user->unit_id;
    }

    public static function resolveProgramId(mixed $requestedProgramId, int $unitId): ?int
    {
        if ($requestedProgramId === null || $requestedProgramId === '') {
            return null;
        }

        if (! is_numeric($requestedProgramId)) {
            throw ValidationException::withMessages([
                'data.program_id' => 'Program kerja tidak valid.',
            ]);
        }

        $program = Program::query()->find((int) $requestedProgramId);

        if (! $program instanceof Program || $program->unit_id !== $unitId) {
            throw ValidationException::withMessages([
                'data.program_id' => 'Program kerja harus berasal dari unit yang sama.',
            ]);
        }

        return $program->id;
    }
}
