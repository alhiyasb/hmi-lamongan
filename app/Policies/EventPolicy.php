<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Event;
use App\Models\User;

class EventPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasCabangScope() || $user->isAdminKomisariat();
    }

    public function view(User $user, Event $event): bool
    {
        return $user->canViewUnit($event->unit_id);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::SuperAdmin, UserRole::AdminCabang)
            || ($user->isAdminKomisariat() && $user->unit_id !== null);
    }

    public function update(User $user, Event $event): bool
    {
        return $user->canManageUnit($event->unit_id);
    }

    public function publish(User $user, Event $event): bool
    {
        return $user->hasRole(UserRole::SuperAdmin, UserRole::AdminCabang);
    }

    public function delete(User $user, Event $event): bool
    {
        return $user->hasRole(UserRole::SuperAdmin, UserRole::AdminCabang);
    }
}
