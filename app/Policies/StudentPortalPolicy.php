<?php

namespace App\Policies;

use App\Models\Domain\Students\Models\Student;
use App\Models\User;
use Spatie\Permission\PermissionRegistrar;

class StudentPortalPolicy
{
    public function viewOwnPortal(User $user, Student $student): bool
    {
        $schoolId = app(PermissionRegistrar::class)->getPermissionsTeamId();
        $profile = $user->studentProfile;

        return $schoolId !== null
            && $user->is_active
            && $user->tokenCan('student:portal')
            && $profile?->status === 'active'
            && $profile->student_id === $student->getKey()
            && $student->enrollments()
                ->where('school_id', $schoolId)
                ->where('status', 'active')
                ->exists();
    }
}
