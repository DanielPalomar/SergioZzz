<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->hasRole(UserRole::ADMIN->value);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, User $managedUser): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, User $managedUser): bool
    {
        if (! $this->viewAny($user)) {
            return false;
        }

        if ((int) $user->id === (int) $managedUser->id) {
            return false;
        }

        if ($managedUser->hasRole(UserRole::ADMIN->value)
            && User::role(UserRole::ADMIN->value)->where('is_active', true)->count() <= 1) {
            return false;
        }

        return true;
    }
}
