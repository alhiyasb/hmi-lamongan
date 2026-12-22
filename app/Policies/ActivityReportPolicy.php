<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\ActivityReport;
use App\Models\User;

class ActivityReportPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasCabangScope() || $user->isAdminKomisariat();
    }

    public function view(User $user, ActivityReport $activityReport): bool
    {
        return $user->canViewUnit($activityReport->unit_id);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::SuperAdmin, UserRole::AdminCabang)
            || ($user->isAdminKomisariat() && $user->unit_id !== null);
    }

    public function update(User $user, ActivityReport $activityReport): bool
    {
        return $user->canManageUnit($activityReport->unit_id);
    }

    public function submit(User $user, ActivityReport $activityReport): bool
    {
        return $user->canManageUnit($activityReport->unit_id);
    }

    public function review(User $user, ActivityReport $activityReport): bool
    {
        return $user->hasRole(UserRole::SuperAdmin, UserRole::AdminCabang);
    }

    public function delete(User $user, ActivityReport $activityReport): bool
    {
        return false;
    }
}
