<?php

namespace App\Repositories\Eloquent\Schools;

use App\Models\Domain\Schools\Models\School;
use App\Models\Domain\Schools\Models\SchoolAuthSettings;
use App\Repositories\Contracts\Schools\SchoolAuthSettingsRepositoryInterface;

final class EloquentSchoolAuthSettingsRepository implements SchoolAuthSettingsRepositoryInterface
{
    public function forSchool(School $school): SchoolAuthSettings
    {
        return $school->authSettings;
    }

    /** @param array<string, bool> $attributes */
    public function updateForSchool(School $school, array $attributes): SchoolAuthSettings
    {
        $settings = $school->authSettings()->firstOrCreate([], [
            'student_identifier_login_enabled' => true,
            'student_email_login_enabled' => true,
            'student_accounts_enabled' => true,
            'temporary_password_change_required' => true,
            'homework_submissions_enabled' => true,
        ]);

        return $settings->fill($attributes)->save() ? $settings->refresh() : $settings;
    }
}
