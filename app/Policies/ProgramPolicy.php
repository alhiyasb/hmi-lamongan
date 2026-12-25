<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Program;
use App\Models\User;

class ProgramPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasCabangScope()
            || $user->isAdminKomisariat()
            || $user->isPengurus();
    }

    public function view(User $user, Program $program): bool
    {
        return $user->canViewUnit($program->unit_id);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::SuperAdmin, UserRole::AdminCabang)
            || (($user->isAdminKomisariat() || $user->isPengurus()) && $user->unit_id !== null);
    }

    public function update(User $user, Program $program): bool
    {
        return $user->canManageUnit($program->unit_id)
            || ($user->isPengurus() && $user->belongsToUnit($program->unit_id));
    }

    public function submit(User $user, Program $program): bool
    {
        return $user->canManageUnit($program->unit_id)
            || ($user->isPengurus() && $user->belongsToUnit($program->unit_id));
    }

    public function review(User $user, Program $program): bool
    {
        return $user->hasRole(UserRole::SuperAdmin, UserRole::AdminCabang)
            || ($user->isAdminKomisariat() && $user->belongsToUnit($program->unit_id));
    }

    public function delete(User $user, Program $program): bool
    {
        return false;
    }
}