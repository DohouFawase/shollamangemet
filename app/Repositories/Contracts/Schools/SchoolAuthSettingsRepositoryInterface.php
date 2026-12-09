<?php

namespace App\Repositories\Contracts\Schools;

use App\Models\Domain\Schools\Models\School;
use App\Models\Domain\Schools\Models\SchoolAuthSettings;

interface SchoolAuthSettingsRepositoryInterface
{
    public function forSchool(School $school): SchoolAuthSettings;

    /** @param array<string, bool> $attributes */
    public function updateForSchool(School $school, array $attributes): SchoolAuthSettings;
}
