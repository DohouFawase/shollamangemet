<?php

namespace App\Policies;

use App\Models\Domain\Schools\Models\SchoolMembership;
use App\Models\User;
use Spatie\Permission\PermissionRegistrar;

class SchoolMembershipPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $this->canManageSchoolMemberships($user);
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, SchoolMembership $schoolMembership): bool
    {
        return $this->canManageSchoolMemberships($user)
            && $schoolMembership->school_id === app(PermissionRegistrar::class)->getPermissionsTeamId();
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $this->canManageSchoolMemberships($user);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, SchoolMembership $schoolMembership): bool
    {
        return $this->view($user, $schoolMembership);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, SchoolMembership $schoolMembership): bool
    {
        return $this->view($user, $schoolMembership);
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, SchoolMembership $schoolMembership): bool
    {
        return $this->view($user, $schoolMembership);
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, SchoolMembership $schoolMembership): bool
    {
        return $this->view($user, $schoolMembership);
    }

    private function canManageSchoolMemberships(User $user): bool
    {
        $schoolId = app(PermissionRegistrar::class)->getPermissionsTeamId();

        return $schoolId !== null
            && $user->schoolMemberships()
                ->where('school_id', $schoolId)
                ->where('status', 'active')
                ->exists()
            && $user->can('memberships.manage');
    }
}
