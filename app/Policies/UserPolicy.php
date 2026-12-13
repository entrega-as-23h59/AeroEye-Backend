<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, User $target): bool
    {
        return User::visibleTo($user)->whereKey($target->id)->exists();
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::Admin, UserRole::Manager, UserRole::SuperAdmin);
    }

    public function update(User $user, User $target): bool
    {
        if ($user->is($target)) {
            return true;
        }
        if (! in_array($target->role, $user->role->factoryMemberRoles(), true)) {
            return false;
        }
        return User::visibleTo($user)->whereKey($target->id)->exists();
    }

    public function changeRole(User $user, User $target): bool
    {
        return $this->canManage($user, $target);
    }

    public function delete(User $user, User $target): bool
    {
        return $this->canManage($user, $target);
    }

    public function restore(User $user, User $target): bool
    {
        return $this->canManage($user, $target, withTrashed: true);
    }

    public function resendInvite(User $user, User $target): bool
    {
        return $this->canManage($user, $target);
    }

    public function forceDelete(User $user, User $target): bool
    {
        return false;
    }

    private function canManage(User $user, User $target, bool $withTrashed = false): bool
    {
        if ($user->is($target) || ! $user->outranks($target)) {
            return false;
        }

        return User::visibleTo($user)
            ->when($withTrashed, fn ($query) => $query->withTrashed())
            ->whereKey($target->id)
            ->exists();
    }
}
