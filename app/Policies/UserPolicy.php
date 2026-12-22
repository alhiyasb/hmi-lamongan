<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(UserRole::SuperAdmin, UserRole::AdminCabang);
    }

    public function view(User $user, User $model): bool
    {
        return $user->hasRole(UserRole::SuperAdmin, UserRole::AdminCabang)
            || ($user->isActive() && $user->is($model));
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function update(User $user, User $model): bool
    {
        return $user->isSuperAdmin();
    }

    public function deactivate(User $user, User $model): bool
    {
        return $user->isSuperAdmin() && ! $user->is($model);
    }

    public function delete(User $user, User $model): bool
    {
        return false;
    }
}
