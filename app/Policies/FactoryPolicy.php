<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Factory;
use App\Models\User;

class FactoryPolicy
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
    public function view(User $user, Factory $factory): bool
    {
        return Factory::visibleTo($user)->whereKey($factory->id)->exists();
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::Admin);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Factory $factory): bool
    {
        return $user->hasRole(UserRole::Admin, UserRole::Manager) && $this->view($user, $factory);
    }

    /**
     * Determine whether the user can add people to this factory.
     * Admins manage the factories of their enterprise; managers the factories they belong to.
     */
    public function addMember(User $user, Factory $factory): bool
    {
        return $user->hasRole(UserRole::Admin, UserRole::Manager) && $this->view($user, $factory);
    }

    /**
     * Determine whether the user can remove this person from this factory.
     */
    public function removeMember(User $user, Factory $factory, User $member): bool
    {
        return $this->addMember($user, $factory)
            && in_array($member->role, $user->role->factoryMemberRoles(), true);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Factory $factory): bool
    {
        return $user->hasRole(UserRole::Admin) && $this->view($user, $factory);
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Factory $factory): bool
    {
        return $user->hasRole(UserRole::Admin)
            && Factory::visibleTo($user)->withTrashed()->whereKey($factory->id)->exists();
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Factory $factory): bool
    {
        return false;
    }
}
