<?php

namespace App\Http\Controllers\Api\V1\Academics;

use App\Http\Controllers\Controller;
use App\Models\Domain\Academics\Models\AcademicYear;
use App\Models\Domain\Schools\Models\School;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class AcademicExamController extends Controller
{
    public function index(School $school, string $academicYearId): JsonResponse
    {
        $year = $this->year($school, $academicYearId);

        return response()->json($year->evaluations()->with('academicPeriod')->orderBy('scheduled_at')->get());
    }

    public function store(Request $request, School $school, string $academicYearId): JsonResponse
    {
        $year = $this->year($school, $academicYearId);
        abort_if($year->status === 'closed', 409, 'Cette année scolaire est clôturée.');
        $data = $request->validate($this->rules($school, $year));
        $this->validateSchedule($data, $school, $year);
        $evaluation = $year->evaluations()->create([...$data, 'school_id' => $school->getKey()]);

        return response()->json($evaluation, 201);
    }

    public function update(Request $request, School $school, string $academicYearId, string $examId): JsonResponse
    {
        $year = $this->year($school, $academicYearId);
        abort_if($year->status === 'closed', 409, 'Cette année scolaire est clôturée.');
        $evaluation = $year->evaluations()->where('school_id', $school->getKey())->findOrFail($examId);
        $data = $request->validate($this->rules($school, $year, true));
        $this->validateSchedule([...$evaluation->getAttributes(), ...$data], $school, $year);
        $evaluation->update($data);

        return response()->json($evaluation->refresh());
    }

    public function destroy(School $school, string $academicYearId, string $examId): JsonResponse
    {
        $year = $this->year($school, $academicYearId);
        abort_if($year->status === 'closed', 409, 'Cette année scolaire est clôturée.');
        $year->evaluations()->where('school_id', $school->getKey())->findOrFail($examId)->delete();

        return response()->json(status: 204);
    }

    /** @return array<string, array<mixed>> */
    private function rules(School $school, AcademicYear $year, bool $sometimes = false): array
    {
        $required = $sometimes ? 'sometimes' : 'required';

        return [
            'academic_period_id' => [
                'nullable', Rule::exists('academic_periods', 'id')->where('school_id', $school->getKey())->where('academic_year_id', $year->getKey()),
            ],
            'school_class_id' => [
                'nullable', Rule::exists('school_classes', 'id')->where('school_id', $school->getKey())->where('academic_year_id', $year->getKey()),
            ],
            'subject_id' => ['nullable', Rule::exists('subjects', 'id')->where('school_id', $school->getKey())],
            'name' => [$required, 'string', 'max:150'],
            'type' => [$required, 'in:exam,continuous'],
            'scheduled_at' => [$required, 'date'],
            'maximum_score' => [$required, 'numeric', 'gt:0'],
            'coefficient' => [$required, 'numeric', 'gt:0'],
            'description' => ['sometimes', 'nullable', 'string', 'max:5000'],
        ];
    }

    private function year(School $school, string $academicYearId): AcademicYear
    {
        return AcademicYear::query()->where('school_id', $school->getKey())->findOrFail($academicYearId);
    }

    /** @param array<string, mixed> $data */
    private function validateSchedule(array $data, School $school, AcademicYear $year): void
    {
        $scheduledAt = $data['scheduled_at'];
        if ($scheduledAt === null || $scheduledAt === '') {
            return;
        }
        abort_if($year->starts_on === null || $year->ends_on === null, 409, 'Définissez les dates de l’année scolaire avant de planifier un examen.');
        $date = Carbon::parse($scheduledAt)->toDateString();
        abort_unless(
            $date >= $year->starts_on->toDateString() && $date <= $year->ends_on->toDateString(),
            422,
            'La date de l’examen doit être comprise dans l’année scolaire.',
        );

        if (($data['academic_period_id'] ?? null) !== null) {
            $period = $year->periods()->where('school_id', $school->getKey())->findOrFail($data['academic_period_id']);
            abort_if($period->status === 'closed', 409, 'Cette période est clôturée.');
            abort_unless(
                $date >= $period->starts_on->toDateString() && $date <= $period->ends_on->toDateString(),
                422,
                'La date de l’examen doit être comprise dans la période choisie.',
            );
        }
    }
}
