<?php

namespace App\Http\Requests\Api\V1\Grades;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreGradeRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user('api')?->can('grades.record') ?? false;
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
            'grades' => ['required', 'array', 'min:1', 'max:100'],
            'grades.*.enrollment_id' => ['required', 'uuid', 'distinct', Rule::exists('enrollments', 'id')->where('school_id', $schoolId)->where('status', 'active')],
            'grades.*.score' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:10000'],
            'grades.*.mark_status' => ['sometimes', Rule::in(['graded', 'absent', 'excused', 'exempted'])],
            'grades.*.teacher_comment' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'reason' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ];
    }
}
