<?php

namespace App\Policies;

use App\Models\Domain\Homework\Models\HomeworkSubmission;
use App\Models\User;
use Spatie\Permission\PermissionRegistrar;

class HomeworkSubmissionPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('homework.review') && app(PermissionRegistrar::class)->getPermissionsTeamId() !== null;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, HomeworkSubmission $homeworkSubmission): bool
    {
        return $homeworkSubmission->homework?->school_id === app(PermissionRegistrar::class)->getPermissionsTeamId()
            && $user->can('homework.review');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->tokenCan('student:portal') || $user->can('homework.submit');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, HomeworkSubmission $homeworkSubmission): bool
    {
        return $homeworkSubmission->homework?->school_id === app(PermissionRegistrar::class)->getPermissionsTeamId()
            && $user->can('homework.review');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, HomeworkSubmission $homeworkSubmission): bool
    {
        return false;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, HomeworkSubmission $homeworkSubmission): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, HomeworkSubmission $homeworkSubmission): bool
    {
        return false;
    }
}
