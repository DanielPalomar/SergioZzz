<?php

namespace App\Policies;

use App\Models\Shift;
use App\Models\User;

class ShiftPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->can('calendar.view.own');
    }

    public function view(User $user, Shift $shift): bool
    {
        return $user->is_active && (int) $shift->user_id === (int) $user->id;
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->can('shifts.manage.own');
    }

    public function update(User $user, Shift $shift): bool
    {
        return $user->is_active
            && $user->can('shifts.manage.own')
            && (int) $shift->user_id === (int) $user->id;
    }

    public function delete(User $user, Shift $shift): bool
    {
        return $this->update($user, $shift);
    }
}
