<?php

namespace App\Http\Controllers\Api\V1\Classes;

use App\Http\Controllers\Controller;
use App\Models\Domain\Academics\Models\AcademicYear;
use App\Models\Domain\Classes\Models\ClassChange;
use App\Models\Domain\Classes\Models\SchoolClass;
use App\Models\Domain\Enrollments\Models\Enrollment;
use App\Models\Domain\Schools\Models\School;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ClassAssignmentController extends Controller
{
    public function store(Request $request, School $school, SchoolClass $schoolClass): JsonResponse
    {
        $this->ensureClassBelongsToSchool($school, $schoolClass);
        abort_if($schoolClass->status !== 'active', 409, 'Cette classe n’accepte plus d’élèves.');
        abort_if(AcademicYear::query()->where('school_id', $school->getKey())->whereKey($schoolClass->academic_year_id)->value('status') === 'closed', 409, 'L’année scolaire de cette classe est clôturée.');
        $data = $request->validate([
            'enrollment_id' => ['required', 'uuid'],
            'reason' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ]);
        $enrollment = Enrollment::query()
            ->where('school_id', $school->getKey())
            ->where('academic_year_id', $schoolClass->academic_year_id)
            ->where('status', 'active')
            ->findOrFail($data['enrollment_id']);
        abort_if($enrollment->school_class_id === $schoolClass->getKey(), 409, 'Cet élève est déjà affecté à cette classe.');

        $change = DB::transaction(function () use ($request, $school, $schoolClass, $enrollment, $data): ClassChange {
            $lockedClass = SchoolClass::query()->whereKey($schoolClass->getKey())->lockForUpdate()->firstOrFail();
            $currentSize = Enrollment::query()
                ->where('school_id', $school->getKey())
                ->where('academic_year_id', $lockedClass->academic_year_id)
                ->where('school_class_id', $lockedClass->getKey())
                ->where('status', 'active')
                ->count();
            abort_if($lockedClass->capacity !== null && $currentSize >= $lockedClass->capacity, 409, 'La capacité maximale de cette classe est atteinte.');

            $fromClass = $enrollment->school_class_id
                ? $school->classes()->whereKey($enrollment->school_class_id)->first()
                : null;
            $enrollment->update(['school_class_id' => $lockedClass->getKey()]);

            return ClassChange::query()->create([
                'school_id' => $school->getKey(),
                'academic_year_id' => $lockedClass->academic_year_id,
                'enrollment_id' => $enrollment->getKey(),
                'from_school_class_id' => $fromClass?->getKey(),
                'from_class_name' => $fromClass?->name,
                'to_school_class_id' => $lockedClass->getKey(),
                'to_class_name' => $lockedClass->name,
                'reason' => $data['reason'] ?? null,
                'changed_by_user_id' => $request->user()->getKey(),
            ]);
        });

        return response()->json($change->load(['enrollment.student', 'fromClass', 'toClass']), 201);
    }

    public function history(School $school, Enrollment $enrollment): JsonResponse
    {
        abort_unless((string) $enrollment->school_id === (string) $school->getKey(), 404);
        $changes = ClassChange::query()
            ->where('school_id', $school->getKey())
            ->where('academic_year_id', $enrollment->academic_year_id)
            ->where('enrollment_id', $enrollment->getKey())
            ->with(['fromClass', 'toClass'])
            ->orderBy('created_at')
            ->get();

        return response()->json($changes);
    }

    private function ensureClassBelongsToSchool(School $school, SchoolClass $schoolClass): void
    {
        abort_unless((string) $schoolClass->school_id === (string) $school->getKey(), 404);
    }
}
