<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Division;
use App\Models\User;

class DivisionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasCabangScope() || $user->isAdminKomisariat();
    }

    public function view(User $user, Division $division): bool
    {
        return $user->hasCabangScope() || $user->isAdminKomisariat();
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::SuperAdmin, UserRole::AdminCabang);
    }

    public function update(User $user, Division $division): bool
    {
        return $user->hasRole(UserRole::SuperAdmin, UserRole::AdminCabang);
    }

    public function delete(User $user, Division $division): bool
    {
        return false;
    }
}
