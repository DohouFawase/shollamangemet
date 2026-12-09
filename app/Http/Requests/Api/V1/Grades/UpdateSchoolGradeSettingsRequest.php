<?php

namespace App\Http\Requests\Api\V1\Grades;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSchoolGradeSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('api')?->can('grades.settings.manage') ?? false;
    }

    /** @return array<string, array<mixed>> */
    public function rules(): array
    {
        return [
            'regime' => ['sometimes', Rule::in(['trimestrial', 'semestrial'])],
            'default_maximum_score' => ['sometimes', 'numeric', 'gt:0', 'max:10000'],
            'evaluation_types' => ['sometimes', 'array', 'min:1', 'max:30'],
            'evaluation_types.*.key' => ['required', 'string', 'regex:/^[a-z][a-z0-9_]{1,49}$/'],
            'evaluation_types.*.label' => ['required', 'string', 'max:100'],
            'evaluation_types.*.active' => ['sometimes', 'boolean'],
            'evaluation_counts' => ['sometimes', 'array'],
            'evaluation_counts.*' => ['integer', 'between:0,50'],
            'grading_rules' => ['sometimes', 'array'],
            'grading_rules.reference_scale' => ['sometimes', 'numeric', 'gt:0', 'max:10000'],
            'grading_rules.method' => ['sometimes', Rule::in(['simple_average', 'weighted_average', 'evaluation_coefficients', 'grouped'])],
            'grading_rules.groups' => ['sometimes', 'array', 'min:1', 'max:30'],
            'grading_rules.groups.*.name' => ['sometimes', 'string', 'max:80'],
            'grading_rules.groups.*.types' => ['sometimes', 'array', 'min:1'],
            'grading_rules.groups.*.types.*' => ['string', 'max:50'],
            'grading_rules.groups.*.sequence_numbers' => ['sometimes', 'array'],
            'grading_rules.groups.*.sequence_numbers.*' => ['integer', 'min:1', 'max:50'],
            'grading_rules.groups.*.method' => ['sometimes', Rule::in(['simple_average', 'weighted_average'])],
            'grading_rules.groups.*.weight' => ['sometimes', 'numeric', 'gt:0', 'max:10000'],
            'grading_rules.missing_subject_policy' => ['sometimes', Rule::in(['exclude', 'require_all', 'zero'])],
            'grading_rules.missing_period_policy' => ['sometimes', Rule::in(['exclude', 'require_all'])],
            'grading_rules.missing_group_policy' => ['sometimes', Rule::in(['exclude', 'require_all'])],
            'grading_rules.annual_period_weights' => ['sometimes', 'array'],
            'grading_rules.annual_period_weights.*' => ['numeric', 'gt:0', 'max:10000'],
            'grading_rules.pass_average' => ['sometimes', 'numeric', 'gte:0', 'max:10000'],
            'grading_rules.appreciation_bands' => ['sometimes', 'array'],
            'grading_rules.appreciation_bands.*.minimum' => ['required', 'numeric'],
            'grading_rules.appreciation_bands.*.maximum' => ['required', 'numeric'],
            'grading_rules.appreciation_bands.*.label' => ['required', 'string', 'max:120'],
            'rounding_rules' => ['sometimes', 'array'],
            'rounding_rules.mode' => ['sometimes', Rule::in(['half_up', 'half_down', 'up', 'down'])],
            'rounding_rules.decimal_places' => ['sometimes', 'integer', 'between:0,4'],
            'ranking_rules' => ['sometimes', 'array'],
            'ranking_rules.tie_method' => ['sometimes', Rule::in(['competition', 'dense', 'ordinal'])],
        ];
    }
}
