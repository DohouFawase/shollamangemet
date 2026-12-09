<?php

namespace App\Http\Controllers\Api\V1\Academics;

use App\Http\Controllers\Controller;
use App\Models\Domain\Academics\Models\AcademicYear;
use App\Models\Domain\Schools\Models\School;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AcademicRulesController extends Controller
{
    public function show(School $school, string $academicYearId): JsonResponse
    {
        return response()->json($this->year($school, $academicYearId)->only([
            'id', 'grading_rules', 'rounding_rules', 'promotion_rules',
        ]));
    }

    public function update(Request $request, School $school, string $academicYearId): JsonResponse
    {
        $year = $this->year($school, $academicYearId);
        abort_if($year->status === 'closed', 409, 'Cette année scolaire est clôturée.');
        $data = $request->validate([
            'grading_rules' => ['sometimes', 'array:maximum_score,method,weights'],
            'grading_rules.maximum_score' => ['sometimes', 'numeric', 'gt:0'],
            'grading_rules.method' => ['sometimes', 'string', 'max:50'],
            'grading_rules.weights' => ['sometimes', 'array'],
            'grading_rules.weights.*' => ['numeric', 'gt:0'],
            'rounding_rules' => ['sometimes', 'array:mode,decimal_places'],
            'rounding_rules.mode' => ['sometimes', 'in:half_up,half_down,up,down'],
            'rounding_rules.decimal_places' => ['sometimes', 'integer', 'between:0,4'],
            'promotion_rules' => ['sometimes', 'array:pass_average,repeat_below,orientation'],
            'promotion_rules.pass_average' => ['sometimes', 'numeric', 'between:0,10000'],
            'promotion_rules.repeat_below' => ['sometimes', 'numeric', 'between:0,10000'],
            'promotion_rules.orientation' => ['sometimes', 'array'],
        ]);
        foreach (['grading_rules', 'rounding_rules', 'promotion_rules'] as $ruleset) {
            if (isset($data[$ruleset]) && is_array($year->{$ruleset})) {
                $data[$ruleset] = array_replace_recursive($year->{$ruleset}, $data[$ruleset]);
            }
        }
        $year->update($data);

        return response()->json($year->refresh()->only(['id', 'grading_rules', 'rounding_rules', 'promotion_rules']));
    }

    private function year(School $school, string $academicYearId): AcademicYear
    {
        return AcademicYear::query()->where('school_id', $school->getKey())->findOrFail($academicYearId);
    }
}
