<?php

namespace App\Policies;

use App\Models\Domain\Parents\Models\ParentStudent;
use App\Models\Domain\Students\Models\Student;
use App\Models\User;
use Spatie\Permission\PermissionRegistrar;

class ParentStudentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('parents.manage') && app(PermissionRegistrar::class)->getPermissionsTeamId() !== null;
    }

    public function create(User $user, ?Student $student = null): bool
    {
        $schoolId = app(PermissionRegistrar::class)->getPermissionsTeamId();

        return $schoolId !== null
            && $user->can('parents.manage')
            && ($student === null || $student->enrollments()->where('school_id', $schoolId)->where('status', 'active')->exists());
    }

    public function update(User $user, ParentStudent $link): bool
    {
        return $this->manageLink($user, $link);
    }

    public function delete(User $user, ParentStudent $link): bool
    {
        return $this->manageLink($user, $link);
    }

    public function viewHistory(User $user, ParentStudent $link): bool
    {
        return $this->manageLink($user, $link);
    }

    public function viewChildResource(User $user, ParentStudent $link, string $permission): bool
    {
        $schoolId = app(PermissionRegistrar::class)->getPermissionsTeamId();
        $parentProfile = $user->parentProfile;

        return $schoolId !== null
            && $user->is_active
            && $user->tokenCan('parent:portal')
            && $parentProfile?->status === 'active'
            && $link->parent_profile_id === $parentProfile->getKey()
            && $link->status === 'active'
            && $link->allows($permission, (string) $schoolId)
            && $link->student?->enrollments()
                ->where('school_id', $schoolId)
                ->where('status', 'active')
                ->exists();
    }

    private function manageLink(User $user, ParentStudent $link): bool
    {
        $schoolId = app(PermissionRegistrar::class)->getPermissionsTeamId();

        return $schoolId !== null
            && $user->can('parents.manage')
            && $link->student?->enrollments()->where('school_id', $schoolId)->where('status', 'active')->exists();
    }
}
