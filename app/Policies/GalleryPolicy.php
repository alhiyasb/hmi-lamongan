<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Gallery;
use App\Models\User;

class GalleryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasCabangScope() || $user->isAdminKomisariat();
    }

    public function view(User $user, Gallery $gallery): bool
    {
        return $user->canViewUnit($gallery->unit_id);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::SuperAdmin, UserRole::AdminCabang)
            || ($user->isAdminKomisariat() && $user->unit_id !== null);
    }

    public function update(User $user, Gallery $gallery): bool
    {
        return $user->canManageUnit($gallery->unit_id);
    }

    public function publish(User $user, Gallery $gallery): bool
    {
        return $user->hasRole(UserRole::SuperAdmin, UserRole::AdminCabang);
    }

    public function delete(User $user, Gallery $gallery): bool
    {
        return $user->hasRole(UserRole::SuperAdmin, UserRole::AdminCabang);
    }
}
