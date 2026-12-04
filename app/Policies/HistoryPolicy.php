<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\History;
use App\Models\User;

class HistoryPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function before(User $user, string $ability): ?bool
    {
        return $user->hasRole(UserRole::SuperAdmin) ? true : null;
    }

    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, History $history): bool
    {
        return History::visibleTo($user)->whereKey($history->id)->exists();
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return false;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, History $history): bool
    {
        return false;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, History $history): bool
    {
        return false; // $user->hasRole(UserRole::Admin, UserRole::Manager) && $this->view($user, $history);
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, History $history): bool
    {
        return false; // $user->hasRole(UserRole::Admin, UserRole::Manager)&& History::visibleTo($user)->withTrashed()->whereKey($history->id)->exists();
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, History $history): bool
    {
        return false;
    }
}
