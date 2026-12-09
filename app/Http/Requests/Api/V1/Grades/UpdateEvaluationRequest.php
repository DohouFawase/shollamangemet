<?php

namespace App\Http\Requests\Api\V1\Grades;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEvaluationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user('api')?->can('grades.evaluations.update') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $schoolId = $this->route('school')?->getKey();

        return [
            'name' => ['sometimes', 'required', 'string', 'max:150'],
            'type' => ['sometimes', 'required', 'string', 'regex:/^[a-z][a-z0-9_]{1,49}$/'],
            'sequence_number' => ['sometimes', 'nullable', 'integer', 'between:1,50'],
            'scheduled_at' => ['sometimes', 'required', 'date'],
            'maximum_score' => ['sometimes', 'numeric', 'gt:0', 'max:10000'],
            'coefficient' => ['sometimes', 'numeric', 'gt:0', 'max:10000'],
            'description' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'status' => ['sometimes', Rule::in(['draft', 'published'])],
            'teacher_membership_id' => ['sometimes', 'nullable', 'uuid', Rule::exists('school_memberships', 'id')->where('school_id', $schoolId)->where('status', 'active')],
        ];
    }
}
