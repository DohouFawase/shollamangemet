<?php

namespace App\Http\Controllers\Api\V1\Schools;

use App\Application\Actions\Schools\UpdateSchoolAuthSettingsAction;
use App\Application\DTOs\Schools\UpdateSchoolAuthSettingsData;
use App\Application\Queries\Schools\GetSchoolAuthSettingsQuery;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Schools\UpdateSchoolAuthSettingsRequest;
use App\Models\Domain\Schools\Models\School;
use Illuminate\Http\JsonResponse;

class SchoolAuthSettingsController extends Controller
{
    public function show(School $school, GetSchoolAuthSettingsQuery $query): JsonResponse
    {
        return response()->json($query->handle($school));
    }

    public function update(
        UpdateSchoolAuthSettingsRequest $request,
        School $school,
        UpdateSchoolAuthSettingsAction $action,
    ): JsonResponse {
        $data = $request->validated();
        $settings = $action->handle($school, new UpdateSchoolAuthSettingsData(
            $data['student_identifier_login_enabled'] ?? null,
            $data['student_email_login_enabled'] ?? null,
            $data['student_accounts_enabled'] ?? null,
            $data['temporary_password_change_required'] ?? null,
            $data['homework_submissions_enabled'] ?? null,
        ));

        return response()->json($settings);
    }
}
