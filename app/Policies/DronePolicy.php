<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Drone;
use App\Models\User;

class DronePolicy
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
    public function view(User $user, Drone $drone): bool
    {
        return Drone::visibleTo($user)->whereKey($drone->id)->exists();
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::Admin, UserRole::Manager);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Drone $drone): bool
    {
        return $user->hasRole(UserRole::Admin, UserRole::Manager)
            && $this->view($user, $drone);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Drone $drone): bool
    {
        return $user->hasRole(UserRole::Admin, UserRole::Manager) && $this->view($user, $drone);
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Drone $drone): bool
    {
        return $user->hasRole(UserRole::Admin, UserRole::Manager)
            && Drone::visibleTo($user)->withTrashed()->whereKey($drone->id)->exists();
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Drone $drone): bool
    {
        return false;
    }
}
