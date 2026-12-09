<?php

namespace App\Http\Controllers\Api\V1\Enrollments;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Enrollments\StoreEnrollmentRequest;
use App\Http\Requests\Api\V1\Enrollments\UpdateEnrollmentRequest;
use App\Http\Resources\Api\V1\Enrollments\EnrollmentResource;
use App\Models\Domain\Academics\Models\AcademicYear;
use App\Models\Domain\Classes\Models\ClassChange;
use App\Models\Domain\Classes\Models\SchoolClass;
use App\Models\Domain\Enrollments\Models\Enrollment;
use App\Models\Domain\Schools\Models\School;
use App\Models\Domain\Students\Models\Student;
use App\Models\Domain\Students\Models\StudentIdentifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EnrollmentController extends Controller
{
    public function store(StoreEnrollmentRequest $request, School $school): JsonResponse
    {
        $this->authorize('create', Enrollment::class);
        $data = $request->validated();
        $student = Student::query()->findOrFail($data['student_id']);
        abort_if(
            Enrollment::query()->where('school_id', $school->id)
                ->where('student_id', $student->id)->where('status', 'active')->exists(),
            422,
            'The student already has an active enrollment in this school.',
        );

        $identifier = Str::upper(trim($data['student_identifier']));
        $enrollment = DB::transaction(function () use ($data, $school, $student, $identifier, $request): Enrollment {
            $schoolClass = null;
            if (isset($data['school_class_id'])) {
                $academicYear = AcademicYear::query()->where('school_id', $school->getKey())->findOrFail($data['academic_year_id']);
                abort_if($academicYear->status === 'closed', 409, 'L’année scolaire est clôturée.');
                $schoolClass = SchoolClass::query()->where('school_id', $school->getKey())
                    ->where('academic_year_id', $data['academic_year_id'])
                    ->where('status', 'active')
                    ->whereKey($data['school_class_id'])
                    ->lockForUpdate()
                    ->firstOrFail();
                $activeCount = Enrollment::query()->where('school_id', $school->getKey())
                    ->where('academic_year_id', $schoolClass->academic_year_id)
                    ->where('school_class_id', $schoolClass->getKey())
                    ->where('status', 'active')->count();
                abort_if($schoolClass->capacity !== null && $activeCount >= $schoolClass->capacity, 409, 'La capacité maximale de cette classe est atteinte.');
            }
            $enrollment = Enrollment::create([
                'school_id' => $school->id,
                'student_id' => $student->id,
                'academic_year_id' => $data['academic_year_id'] ?? null,
                'school_class_id' => $data['school_class_id'] ?? null,
                'status' => 'active',
                'started_at' => now(),
            ]);

            StudentIdentifier::query()->updateOrCreate(
                ['school_id' => $school->id, 'student_id' => $student->id],
                ['identifier' => $identifier, 'is_active' => true],
            );

            if ($schoolClass !== null) {
                ClassChange::query()->create([
                    'school_id' => $school->getKey(),
                    'academic_year_id' => $schoolClass->academic_year_id,
                    'enrollment_id' => $enrollment->getKey(),
                    'to_school_class_id' => $schoolClass->getKey(),
                    'to_class_name' => $schoolClass->name,
                    'reason' => 'Affectation lors de l’inscription.',
                    'changed_by_user_id' => $request->user()->getKey(),
                ]);
            }

            return $enrollment;
        });

        return response()->json(EnrollmentResource::make($enrollment->load(['student', 'schoolClass'])), 201);
    }

    public function update(UpdateEnrollmentRequest $request, School $school, string $enrollmentId): JsonResponse
    {
        $enrollment = Enrollment::query()->where('school_id', $school->id)->whereKey($enrollmentId)->firstOrFail();
        $this->authorize('update', $enrollment);
        $data = $request->validated();
        $active = $data['status'] === 'active';

        DB::transaction(function () use ($enrollment, $data, $active): void {
            $enrollment->update([
                'status' => $data['status'],
                'ended_at' => $active ? null : ($data['ended_at'] ?? now()),
            ]);
            StudentIdentifier::query()->where('school_id', $enrollment->school_id)
                ->where('student_id', $enrollment->student_id)
                ->update(['is_active' => $active]);
        });

        return response()->json(EnrollmentResource::make($enrollment->refresh()));
    }
}
