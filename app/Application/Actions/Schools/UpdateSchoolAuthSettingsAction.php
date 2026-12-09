<?php

namespace App\Application\Actions\Schools;

use App\Application\DTOs\Schools\UpdateSchoolAuthSettingsData;
use App\Models\Domain\Schools\Models\School;
use App\Models\Domain\Schools\Models\SchoolAuthSettings;
use App\Repositories\Contracts\Schools\SchoolAuthSettingsRepositoryInterface;

final readonly class UpdateSchoolAuthSettingsAction
{
    public function __construct(private SchoolAuthSettingsRepositoryInterface $settings) {}

    public function handle(School $school, UpdateSchoolAuthSettingsData $data): SchoolAuthSettings
    {
        return $this->settings->updateForSchool($school, $data->toAttributes());
    }
}
