<?php

namespace App\Http\Requests\Api\V1\Enrollments;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEnrollmentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user('api')?->can('enrollments.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('student_identifier')) {
            $this->merge(['student_identifier' => mb_strtoupper(trim($this->string('student_identifier')->toString()))]);
        }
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
            'student_id' => ['required', 'uuid', Rule::exists('students', 'id')],
            'student_identifier' => [
                'required', 'string', 'max:80',
                Rule::unique('school_student_identifiers', 'identifier')->where('school_id', $schoolId),
            ],
            'academic_year_id' => [
                'required_with:school_class_id', 'nullable', 'uuid', Rule::exists('academic_years', 'id')->where('school_id', $schoolId),
            ],
            'school_class_id' => [
                'nullable', 'uuid', Rule::exists('school_classes', 'id')
                    ->where('school_id', $schoolId)
                    ->where('academic_year_id', $this->input('academic_year_id'))
                    ->where('status', 'active'),
            ],
        ];
    }
}
