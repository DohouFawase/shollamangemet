<?php

namespace App\Http\Requests\Api\V1\Enrollments;

use App\Models\Domain\Students\Models\StudentIdentifier;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEnrollmentRequest extends FormRequest
{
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

    /** @return array<string, array<mixed>> */
    public function rules(): array
    {
        $schoolId = $this->route('school')?->getKey();
        $existingIdentifierId = $this->input('student_id')
            ? StudentIdentifier::query()
                ->where('school_id', $schoolId)
                ->where('student_id', $this->input('student_id'))
                ->value('id')
            : null;

        return [
            'student_id' => ['required', 'uuid', Rule::exists('students', 'id')],
            'student_identifier' => [
                'sometimes', 'nullable', 'string', 'max:80',
                Rule::unique('school_student_identifiers', 'identifier')->where('school_id', $schoolId)->ignore($existingIdentifierId),
            ],
            'academic_year_id' => ['sometimes', 'nullable', 'uuid', Rule::exists('academic_years', 'id')->where('school_id', $schoolId)],
            'school_class_id' => [
                'nullable', 'uuid', Rule::exists('school_classes', 'id')
                    ->where('school_id', $schoolId)
                    ->where('academic_year_id', $this->input('academic_year_id'))
                    ->where('status', 'active'),
            ],
            'registration_fee_amount' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:100000000'],
            'registration_fee_status' => ['sometimes', Rule::in(['not_recorded', 'pending', 'waived'])],
        ];
    }
}
