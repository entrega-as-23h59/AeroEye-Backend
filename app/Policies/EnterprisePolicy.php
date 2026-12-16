<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Enterprise;
use App\Models\User;

class EnterprisePolicy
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
    public function view(User $user, Enterprise $enterprise): bool
    {
        return Enterprise::visibleTo($user)->whereKey($enterprise->id)->exists();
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
    public function update(User $user, Enterprise $enterprise): bool
    {
        return $user->hasRole(UserRole::Admin) && $this->view($user, $enterprise);
    }

    public function replaceAdmin(User $user, Enterprise $enterprise): bool
    {
        return false;
    }
    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Enterprise $enterprise): bool
    {
        return $user->hasRole(UserRole::Admin) && $this->view($user, $enterprise);
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Enterprise $enterprise): bool
    {
        return $user->hasRole(UserRole::Admin)
            && Enterprise::visibleTo($user)->withTrashed()->whereKey($enterprise->id)->exists();
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Enterprise $enterprise): bool
    {
        return false;
    }
}
