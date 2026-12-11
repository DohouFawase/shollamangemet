<?php

namespace App\Http\Controllers\Api\V1\Schools;

use App\Application\Actions\Schools\CreateSchoolAction;
use App\Application\DTOs\Schools\CreateSchoolData;
use App\Application\Queries\Schools\ListSchoolsQuery;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Schools\StoreSchoolRequest;
use App\Http\Requests\Api\V1\Schools\UpdateSchoolRequest;
use App\Http\Resources\Api\V1\Schools\SchoolResource;
use App\Models\Domain\Academics\Models\AcademicYear;
use App\Models\Domain\Classes\Models\SchoolClass;
use App\Models\Domain\Enrollments\Models\Enrollment;
use App\Models\Domain\Schools\Models\School;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SchoolController extends Controller
{
    public function index(Request $request, ListSchoolsQuery $query): JsonResponse
    {
        $schools = $query->handle($request->user());

        return response()->json(SchoolResource::collection($schools));
    }

    public function store(StoreSchoolRequest $request, CreateSchoolAction $action): JsonResponse
    {
        /** @var User $owner */
        $owner = $request->user();
        $data = $request->validated();
        $school = $action->handle(new CreateSchoolData($data['name'], $data['slug'], $data['school_type'] ?? null), $owner);

        return response()->json(SchoolResource::make($school), 201);
    }

    public function show(School $school): JsonResponse
    {
        return response()->json(SchoolResource::make($school));
    }

    public function update(UpdateSchoolRequest $request, School $school): JsonResponse
    {
        $attributes = $request->safe()->except('logo');
        if ($request->hasFile('logo')) {
            if ($school->logo_path !== null) {
                Storage::disk('public')->delete($school->logo_path);
            }
            $attributes['logo_path'] = $request->file('logo')->store('school-logos', 'public');
        }
        $school->update($attributes);

        return response()->json(SchoolResource::make($school->refresh()));
    }

    public function setStatus(Request $request, School $school): JsonResponse
    {
        $data = $request->validate(['status' => ['required', 'in:active,inactive']]);
        $school->update([
            'status' => $data['status'],
            'archived_at' => $data['status'] === 'active' ? null : $school->archived_at,
        ]);

        return response()->json(SchoolResource::make($school->refresh()));
    }

    public function archive(School $school): JsonResponse
    {
        $school->update(['status' => 'archived', 'archived_at' => now()]);

        return response()->json(['message' => 'Établissement archivé.']);
    }

    public function dashboard(School $school): JsonResponse
    {
        return response()->json([
            'school' => SchoolResource::make($school),
            'counts' => [
                'memberships' => $school->memberships()->where('status', 'active')->count(),
                'students' => Enrollment::query()->where('school_id', $school->getKey())->where('status', 'active')->distinct('student_id')->count('student_id'),
                'classes' => SchoolClass::query()->where('school_id', $school->getKey())->count(),
                'academic_years' => AcademicYear::query()->where('school_id', $school->getKey())->count(),
            ],
            'active_academic_year' => AcademicYear::query()->where('school_id', $school->getKey())->where('status', 'active')->first(),
        ]);
    }
}
