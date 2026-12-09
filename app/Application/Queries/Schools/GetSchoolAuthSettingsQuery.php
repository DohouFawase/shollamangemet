<?php

namespace App\Application\Queries\Schools;

use App\Models\Domain\Schools\Models\School;
use App\Models\Domain\Schools\Models\SchoolAuthSettings;
use App\Repositories\Contracts\Schools\SchoolAuthSettingsRepositoryInterface;

final readonly class GetSchoolAuthSettingsQuery
{
    public function __construct(private SchoolAuthSettingsRepositoryInterface $settings) {}

    public function handle(School $school): SchoolAuthSettings
    {
        return $this->settings->forSchool($school);
    }
}
