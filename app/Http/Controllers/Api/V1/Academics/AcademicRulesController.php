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
            'grading_rules' => ['sometimes', 'array:maximum_score,reference_scale,method,weights,groups,missing_group_policy,missing_period_policy,subject_rules,annual_period_weights,missing_subject_policy,appreciation_bands,pass_average'],
            'grading_rules.maximum_score' => ['sometimes', 'numeric', 'gt:0'],
            'grading_rules.reference_scale' => ['sometimes', 'numeric', 'gt:0'],
            'grading_rules.method' => ['sometimes', 'in:simple_average,weighted_average,evaluation_coefficients,grouped'],
            'grading_rules.weights' => ['sometimes', 'array'],
            'grading_rules.weights.*' => ['numeric', 'gt:0'],
            'grading_rules.groups' => ['sometimes', 'array'],
            'grading_rules.groups.*' => ['array:types,sequence_numbers,method,weight'],
            'grading_rules.groups.*.types' => ['sometimes', 'array'],
            'grading_rules.groups.*.types.*' => ['string', 'max:50'],
            'grading_rules.groups.*.sequence_numbers' => ['sometimes', 'array'],
            'grading_rules.groups.*.sequence_numbers.*' => ['integer', 'min:1'],
            'grading_rules.groups.*.method' => ['sometimes', 'in:simple_average,weighted_average'],
            'grading_rules.groups.*.weight' => ['sometimes', 'numeric', 'gt:0'],
            'grading_rules.missing_group_policy' => ['sometimes', 'in:exclude,require_all'],
            'grading_rules.missing_period_policy' => ['sometimes', 'in:exclude,require_all'],
            'grading_rules.subject_rules' => ['sometimes', 'array'],
            'grading_rules.subject_rules.*' => ['array:method,weights,groups,missing_score_policy'],
            'grading_rules.annual_period_weights' => ['sometimes', 'array'],
            'grading_rules.annual_period_weights.*' => ['numeric', 'gt:0'],
            'grading_rules.missing_subject_policy' => ['sometimes', 'in:exclude,require_all,zero'],
            'grading_rules.appreciation_bands' => ['sometimes', 'array'],
            'grading_rules.appreciation_bands.*' => ['array:minimum,maximum,label'],
            'grading_rules.appreciation_bands.*.minimum' => ['required_with:grading_rules.appreciation_bands.*', 'numeric'],
            'grading_rules.appreciation_bands.*.maximum' => ['required_with:grading_rules.appreciation_bands.*', 'numeric'],
            'grading_rules.appreciation_bands.*.label' => ['required_with:grading_rules.appreciation_bands.*', 'string', 'max:120'],
            'grading_rules.pass_average' => ['sometimes', 'numeric', 'gte:0'],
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
