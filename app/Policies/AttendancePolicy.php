<?php

namespace App\Policies;

use App\Models\Domain\Attendance\Models\Attendance;
use App\Models\User;
use Spatie\Permission\PermissionRegistrar;

class AttendancePolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('attendance.view') && app(PermissionRegistrar::class)->getPermissionsTeamId() !== null;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Attendance $attendance): bool
    {
        return $attendance->school_id === app(PermissionRegistrar::class)->getPermissionsTeamId()
            && $user->can('attendance.view');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can('attendance.record') && app(PermissionRegistrar::class)->getPermissionsTeamId() !== null;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Attendance $attendance): bool
    {
        return $attendance->school_id === app(PermissionRegistrar::class)->getPermissionsTeamId()
            && $user->can('attendance.update');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Attendance $attendance): bool
    {
        return false;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Attendance $attendance): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Attendance $attendance): bool
    {
        return false;
    }
}
