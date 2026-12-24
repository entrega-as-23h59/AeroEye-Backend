<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Anomaly;
use App\Models\Drone;
use App\Models\User;

class DronePolicy
{
    /**
     * Determine whether the user can view any models.
     */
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

    public function refreshToken(User|Drone $actor): bool
    {
        return $actor instanceof Drone && $actor->tokenCan('token:refresh');
    }

    public function issueToken(User $user, Drone $drone): bool
    {
        return $this->update($user, $drone);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Drone $drone): bool
    {
        return $user->hasRole(UserRole::Admin, UserRole::Manager)
            && $this->view($user, $drone);
    }

    public function control(User $user, Drone $drone): bool
    {
        return $user->hasRole(UserRole::Technician)
            && Anomaly::visibleTo($user)->forDrone($drone->id)->exists();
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

    public function watch(User $user, Drone $drone): bool
    {
        if ($user->hasRole(UserRole::Admin)) {
            return $this->view($user, $drone);
        }

        return $user->hasRole(UserRole::Manager, UserRole::Technician, UserRole::Operator)
            && Anomaly::visibleTo($user)->forDrone($drone->id)->exists();
    }
}
