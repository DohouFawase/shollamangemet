<?php

namespace App\Policies;

use App\Models\Domain\Homework\Models\Homework;
use App\Models\User;
use Spatie\Permission\PermissionRegistrar;

class HomeworkPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('homework.view') && app(PermissionRegistrar::class)->getPermissionsTeamId() !== null;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Homework $homework): bool
    {
        return $homework->school_id === app(PermissionRegistrar::class)->getPermissionsTeamId()
            && $user->can('homework.view');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can('homework.create') && app(PermissionRegistrar::class)->getPermissionsTeamId() !== null;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Homework $homework): bool
    {
        return $homework->school_id === app(PermissionRegistrar::class)->getPermissionsTeamId()
            && $user->can('homework.update');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Homework $homework): bool
    {
        return $homework->school_id === app(PermissionRegistrar::class)->getPermissionsTeamId()
            && $user->can('homework.delete');
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Homework $homework): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Homework $homework): bool
    {
        return false;
    }
}
