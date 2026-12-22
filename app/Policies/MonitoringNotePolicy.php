<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\MonitoringNote;
use App\Models\User;

class MonitoringNotePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasCabangScope() || $user->isAdminKomisariat();
    }

    public function view(User $user, MonitoringNote $monitoringNote): bool
    {
        return $user->canViewUnit($monitoringNote->unit_id);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::SuperAdmin, UserRole::AdminCabang);
    }

    public function update(User $user, MonitoringNote $monitoringNote): bool
    {
        return $user->hasRole(UserRole::SuperAdmin, UserRole::AdminCabang);
    }

    public function delete(User $user, MonitoringNote $monitoringNote): bool
    {
        return false;
    }
}
