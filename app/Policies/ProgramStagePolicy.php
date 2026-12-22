<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Program;
use App\Models\ProgramStage;
use App\Models\User;

class ProgramStagePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasCabangScope() || $user->isAdminKomisariat();
    }

    public function view(User $user, ProgramStage $programStage): bool
    {
        $program = $programStage->program;

        return $program instanceof Program && $user->canViewUnit($program->unit_id);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::SuperAdmin, UserRole::AdminCabang)
            || ($user->isAdminKomisariat() && $user->unit_id !== null);
    }

    public function update(User $user, ProgramStage $programStage): bool
    {
        $program = $programStage->program;

        return $program instanceof Program && $user->canManageUnit($program->unit_id);
    }

    public function delete(User $user, ProgramStage $programStage): bool
    {
        $program = $programStage->program;

        return $program instanceof Program && $user->canManageUnit($program->unit_id);
    }
}
