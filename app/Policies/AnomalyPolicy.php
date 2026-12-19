<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Anomaly;
use App\Models\User;

class AnomalyPolicy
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
    public function view(User $user, Anomaly $anomaly): bool
    {
        return Anomaly::visibleTo($user)->whereKey($anomaly->id)->exists();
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
    public function update(User $user, Anomaly $anomaly): bool
    {
        return $this->view($user, $anomaly);
    }

    /**
     * Determine whether the user can assign the model.
     */
    public function assign(User $user, Anomaly $anomaly): bool
    {
        return $this->view($user, $anomaly) && ($user->hasRole(UserRole::Admin) || $user->hasRole(UserRole::Manager));
    }

    /**
     * Determine whether the user can unassign the model.
     */
    public function unassign(User $user, Anomaly $anomaly): bool
    {
        return $this->view($user, $anomaly) && ($user->hasRole(UserRole::Admin) || $user->hasRole(UserRole::Manager));
    }

    public function verify(User $user, Anomaly $anomaly): bool
    {
        return $this->view($user, $anomaly) && ($user->hasRole(UserRole::Admin) || $user->hasRole(UserRole::Manager) || $user->hasRole(UserRole::Operator));
    }

    public function unverify(User $user, Anomaly $anomaly): bool
    {
        return $this->verify($user, $anomaly);
    }

    public function start(User $user, Anomaly $anomaly): bool
    {
        return $this->view($user, $anomaly) && ($user->hasRole(UserRole::Admin) || $user->hasRole(UserRole::Manager) || $user->hasRole(UserRole::Technician));
    }

    public function resolve(User $user, Anomaly $anomaly): bool
    {
        return $this->view($user, $anomaly) && ($user->hasRole(UserRole::Admin) || $user->hasRole(UserRole::Manager) || $user->hasRole(UserRole::Technician));
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Anomaly $anomaly): bool
    {
        return $this->view($user, $anomaly) && ($user->hasRole(UserRole::Admin) || $user->hasRole(UserRole::Manager));
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Anomaly $anomaly): bool
    {
        return ($user->hasRole(UserRole::Admin) || $user->hasRole(UserRole::Manager))
            && Anomaly::visibleTo($user)->withTrashed()->whereKey($anomaly->id)->exists();

    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Anomaly $anomaly): bool
    {
        return false;
    }
}
