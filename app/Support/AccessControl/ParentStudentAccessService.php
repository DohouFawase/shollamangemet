<?php

namespace App\Support\AccessControl;

use App\Models\Domain\Parents\Models\ParentStudent;
use App\Models\Domain\Parents\Models\ParentStudentPermission;
use App\Models\Domain\Parents\Models\ParentStudentPermissionHistory;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ParentStudentAccessService
{
    public const PERMISSIONS = ['grades', 'bulletins', 'attendance', 'finance', 'homework', 'documents'];

    /** @param array<string, bool> $permissions */
    public function sync(ParentStudent $link, string $schoolId, array $permissions, User $actor, ?string $reason = null): void
    {
        $unknown = array_diff(array_keys($permissions), self::PERMISSIONS);
        if ($unknown !== []) {
            throw ValidationException::withMessages(['permissions' => 'One or more resource permissions are invalid.']);
        }

        DB::transaction(function () use ($link, $schoolId, $permissions, $actor, $reason): void {
            foreach ($permissions as $permission => $allowed) {
                $current = ParentStudentPermission::query()
                    ->where('parent_student_id', $link->getKey())
                    ->where('school_id', $schoolId)
                    ->where('permission', $permission)
                    ->first();

                if ($current !== null && $current->allowed === (bool) $allowed) {
                    continue;
                }

                ParentStudentPermission::updateOrCreate(
                    ['parent_student_id' => $link->getKey(), 'school_id' => $schoolId, 'permission' => $permission],
                    ['allowed' => (bool) $allowed, 'updated_by_user_id' => $actor->getKey()],
                );

                ParentStudentPermissionHistory::create([
                    'parent_student_id' => $link->getKey(),
                    'school_id' => $schoolId,
                    'permission' => $permission,
                    'old_allowed' => $current?->allowed,
                    'new_allowed' => (bool) $allowed,
                    'changed_by_user_id' => $actor->getKey(),
                    'reason' => $reason,
                ]);
            }
        });
    }

    public function revoke(ParentStudent $link, string $schoolId, User $actor, ?string $reason = null): void
    {
        DB::transaction(function () use ($link, $schoolId, $actor, $reason): void {
            foreach ($link->permissions()->where('school_id', $schoolId)->where('allowed', true)->get() as $permission) {
                $permission->update(['allowed' => false, 'updated_by_user_id' => $actor->getKey()]);
                ParentStudentPermissionHistory::create([
                    'parent_student_id' => $link->getKey(),
                    'school_id' => $schoolId,
                    'permission' => $permission->permission,
                    'old_allowed' => true,
                    'new_allowed' => false,
                    'changed_by_user_id' => $actor->getKey(),
                    'reason' => $reason ?? 'Parent-child access revoked.',
                ]);
            }

        });
    }
}
