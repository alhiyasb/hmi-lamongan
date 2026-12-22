<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Officer;
use App\Models\User;

class OfficerPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasCabangScope() || $user->isAdminKomisariat();
    }

    public function view(User $user, Officer $officer): bool
    {
        return $user->canViewUnit($officer->unit_id);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::SuperAdmin, UserRole::AdminCabang)
            || ($user->isAdminKomisariat() && $user->unit_id !== null);
    }

    public function update(User $user, Officer $officer): bool
    {
        return $user->canManageUnit($officer->unit_id);
    }

    public function delete(User $user, Officer $officer): bool
    {
        return $user->hasRole(UserRole::SuperAdmin, UserRole::AdminCabang);
    }
}
