<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

class UserPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        return $user->hasRole(UserRole::SuperAdmin) ? true : null;
    }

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
        return $user->hasRole(UserRole::Admin, UserRole::Manager);
    }

    public function update(User $user, User $target): bool
    {
        return $user->is($target);
    }

    public function delete(User $user, User $target): bool
    {
        return $this->canManage($user, $target);
    }

    public function restore(User $user, User $target): bool
    {
        return $this->canManage($user, $target, withTrashed: true);
    }

    public function forceDelete(User $user, User $target): bool
    {
        return false;
    }

    private function canManage(User $user, User $target, bool $withTrashed = false): bool
    {
        if ($user->is($target)) {
            return false;
        }

        $visible = User::visibleTo($user)
            ->when($withTrashed, fn ($q) => $q->withTrashed())
            ->whereKey($target->id)
            ->exists();

        if (! $visible) {
            return false;
        }

        return match (true) {
            $user->hasRole(UserRole::Admin) => $target->hasRole(UserRole::Manager, UserRole::Operator),
            $user->hasRole(UserRole::Manager) => $target->hasRole(UserRole::Operator),
            default => false,
        };
    }
}
