<?php

namespace App\Http\Controllers\Api\V1\Academics;

use App\Http\Controllers\Controller;
use App\Models\Domain\Academics\Models\AcademicYear;
use App\Models\Domain\Schools\Models\School;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AcademicPeriodController extends Controller
{
    public function index(School $school, string $academicYearId): JsonResponse
    {
        $year = $this->year($school, $academicYearId);

        return response()->json($year->periods()->orderBy('starts_on')->get());
    }

    public function store(Request $request, School $school, string $academicYearId): JsonResponse
    {
        $year = $this->year($school, $academicYearId);
        abort_if($year->status === 'closed', 409, 'Cette année scolaire est clôturée.');
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('academic_periods', 'name')->where('school_id', $school->getKey())->where('academic_year_id', $year->getKey())],
            'type' => ['required', 'in:trimester,semester,custom'],
            'starts_on' => ['required', 'date', 'after_or_equal:'.$year->starts_on->toDateString(), 'before_or_equal:'.$year->ends_on->toDateString()],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on', 'before_or_equal:'.$year->ends_on->toDateString()],
            'grade_entry_deadline' => ['nullable', 'date', 'after_or_equal:starts_on', 'before_or_equal:'.$year->ends_on->toDateString()],
            'bulletin_publish_at' => ['nullable', 'date', 'after_or_equal:starts_on', 'before_or_equal:'.$year->ends_on->toDateString()],
            'annual_weight' => ['nullable', 'numeric', 'gt:0'],
            'status' => ['sometimes', 'in:planned,open,closed'],
        ]);
        abort_unless(($data['status'] ?? 'planned') !== 'open' || $year->status === 'active', 409, 'Activez l’année scolaire avant d’ouvrir une période.');
        if (($data['status'] ?? null) === 'closed') {
            $data['closed_at'] = now();
        }
        $period = $year->periods()->create([...$data, 'school_id' => $school->getKey()]);

        return response()->json($period, 201);
    }

    public function update(Request $request, School $school, string $academicYearId, string $periodId): JsonResponse
    {
        $year = $this->year($school, $academicYearId);
        abort_if($year->status === 'closed', 409, 'Cette année scolaire est clôturée.');
        $period = $year->periods()->where('school_id', $school->getKey())->findOrFail($periodId);
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:100', Rule::unique('academic_periods', 'name')->where('school_id', $school->getKey())->where('academic_year_id', $year->getKey())->ignore($period->getKey())],
            'type' => ['sometimes', 'required', 'in:trimester,semester,custom'],
            'starts_on' => ['sometimes', 'required', 'date', 'after_or_equal:'.$year->starts_on->toDateString(), 'before_or_equal:'.$year->ends_on->toDateString()],
            'ends_on' => ['sometimes', 'required', 'date', 'before_or_equal:'.$year->ends_on->toDateString()],
            'grade_entry_deadline' => ['sometimes', 'nullable', 'date'],
            'bulletin_publish_at' => ['sometimes', 'nullable', 'date'],
            'annual_weight' => ['sometimes', 'nullable', 'numeric', 'gt:0'],
            'status' => ['sometimes', 'in:planned,open,closed'],
        ]);
        abort_unless(($data['status'] ?? null) !== 'open' || $year->status === 'active', 409, 'Activez l’année scolaire avant d’ouvrir une période.');
        $startsOn = $data['starts_on'] ?? $period->starts_on->toDateString();
        $endsOn = $data['ends_on'] ?? $period->ends_on->toDateString();
        $combinedDates = [
            'starts_on' => $startsOn,
            'ends_on' => $endsOn,
            'grade_entry_deadline' => $data['grade_entry_deadline'] ?? $period->grade_entry_deadline?->toDateString(),
            'bulletin_publish_at' => $data['bulletin_publish_at'] ?? $period->bulletin_publish_at?->toDateString(),
        ];
        validator($combinedDates, [
            'ends_on' => ['after_or_equal:starts_on'],
            'grade_entry_deadline' => ['nullable', 'date', 'after_or_equal:starts_on', 'before_or_equal:'.$year->ends_on->toDateString()],
            'bulletin_publish_at' => ['nullable', 'date', 'after_or_equal:starts_on', 'before_or_equal:'.$year->ends_on->toDateString()],
        ])->validate();
        if (($data['status'] ?? null) === 'closed') {
            $data['closed_at'] = now();
        } elseif (($data['status'] ?? null) === 'open') {
            $data['closed_at'] = null;
        }
        $period->update($data);

        return response()->json($period->refresh());
    }

    public function destroy(School $school, string $academicYearId, string $periodId): JsonResponse
    {
        $year = $this->year($school, $academicYearId);
        abort_if($year->status === 'closed', 409, 'Cette année scolaire est clôturée.');
        $year->periods()->where('school_id', $school->getKey())->findOrFail($periodId)->delete();

        return response()->json(status: 204);
    }

    private function year(School $school, string $academicYearId): AcademicYear
    {
        return AcademicYear::query()->where('school_id', $school->getKey())->findOrFail($academicYearId);
    }
}
