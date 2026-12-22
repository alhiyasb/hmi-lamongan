<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Period;
use App\Models\User;

class PeriodPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasCabangScope() || $user->isAdminKomisariat();
    }

    public function view(User $user, Period $period): bool
    {
        return $user->hasCabangScope() || $user->isAdminKomisariat();
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::SuperAdmin, UserRole::AdminCabang);
    }

    public function update(User $user, Period $period): bool
    {
        return $user->hasRole(UserRole::SuperAdmin, UserRole::AdminCabang);
    }

    public function delete(User $user, Period $period): bool
    {
        return false;
    }
}
