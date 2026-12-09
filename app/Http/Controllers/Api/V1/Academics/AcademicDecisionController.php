<?php

namespace App\Http\Controllers\Api\V1\Academics;

use App\Http\Controllers\Controller;
use App\Models\Domain\Academics\Models\AcademicDecision;
use App\Models\Domain\Academics\Models\AcademicYear;
use App\Models\Domain\Schools\Models\School;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AcademicDecisionController extends Controller
{
    public function index(School $school, string $academicYearId): JsonResponse
    {
        $year = $this->year($school, $academicYearId);

        return response()->json($year->decisions()->with('enrollment.student')->get());
    }

    public function store(Request $request, School $school, string $academicYearId): JsonResponse
    {
        $year = $this->year($school, $academicYearId);
        abort_unless($year->status === 'closed', 409, 'Clôturez l’année scolaire avant de saisir les décisions de fin d’année.');
        $data = $request->validate($this->rules($school, $year));
        $decision = AcademicDecision::query()->create([
            ...$data,
            'school_id' => $school->getKey(),
            'academic_year_id' => $year->getKey(),
            'decided_by_user_id' => $request->user()->getKey(),
            'decided_at' => now(),
        ]);

        return response()->json($decision, 201);
    }

    public function update(Request $request, School $school, string $academicYearId, string $decisionId): JsonResponse
    {
        $year = $this->year($school, $academicYearId);
        abort_unless($year->status === 'closed', 409, 'Clôturez l’année scolaire avant de modifier les décisions.');
        $decision = $year->decisions()->where('school_id', $school->getKey())->findOrFail($decisionId);
        $data = $request->validate($this->rules($school, $year, true, true));
        $decision->update([...$data, 'decided_by_user_id' => $request->user()->getKey(), 'decided_at' => now()]);

        return response()->json($decision->refresh());
    }

    /** @return array<string, array<mixed>> */
    private function rules(School $school, AcademicYear $year, bool $sometimes = false, bool $editing = false): array
    {
        return [
            'enrollment_id' => $editing ? ['prohibited'] : [
                $sometimes ? 'sometimes' : 'required',
                'uuid',
                Rule::exists('enrollments', 'id')->where('school_id', $school->getKey())->where('academic_year_id', $year->getKey()),
                Rule::unique('academic_decisions', 'enrollment_id')->where('academic_year_id', $year->getKey()),
            ],
            'decision' => [$sometimes ? 'sometimes' : 'required', 'in:promoted,repeated,oriented,pending'],
            'next_school_class_id' => [
                'sometimes', 'nullable', 'uuid', Rule::exists('school_classes', 'id')->where('school_id', $school->getKey()),
            ],
            'comment' => ['sometimes', 'nullable', 'string', 'max:5000'],
        ];
    }

    private function year(School $school, string $academicYearId): AcademicYear
    {
        return AcademicYear::query()->where('school_id', $school->getKey())->findOrFail($academicYearId);
    }
}
