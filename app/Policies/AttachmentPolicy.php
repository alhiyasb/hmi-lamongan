<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Attachment;
use App\Models\User;

class AttachmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasCabangScope() || $user->isAdminKomisariat();
    }

    public function view(User $user, Attachment $attachment): bool
    {
        return $user->canViewUnit($attachment->unit_id);
    }

    public function download(User $user, Attachment $attachment): bool
    {
        return $user->canViewUnit($attachment->unit_id);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::SuperAdmin, UserRole::AdminCabang)
            || ($user->isAdminKomisariat() && $user->unit_id !== null);
    }

    public function update(User $user, Attachment $attachment): bool
    {
        return $user->canManageUnit($attachment->unit_id);
    }

    public function delete(User $user, Attachment $attachment): bool
    {
        return false;
    }
}
