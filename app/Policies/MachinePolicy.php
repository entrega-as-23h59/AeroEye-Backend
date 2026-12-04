<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Machine;
use App\Models\User;

class MachinePolicy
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
    public function view(User $user, Machine $machine): bool
    {
        return Machine::visibleTo($user)->whereKey($machine->id)->exists();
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
    public function update(User $user, Machine $machine): bool
    {
        return $user->hasRole(UserRole::Admin, UserRole::Manager, UserRole::Operator)
            && $this->view($user, $machine);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Machine $machine): bool
    {
        return $user->hasRole(UserRole::Admin, UserRole::Manager) && $this->view($user, $machine);
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Machine $machine): bool
    {
        return $user->hasRole(UserRole::Admin, UserRole::Manager)
            && Machine::visibleTo($user)->withTrashed()->whereKey($machine->id)->exists();
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Machine $machine): bool
    {
        return false;
    }
}
