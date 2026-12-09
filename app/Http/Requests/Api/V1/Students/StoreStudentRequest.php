<?php

namespace App\Http\Requests\Api\V1\Students;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('api')?->can('students.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('student_identifier')) {
            $this->merge(['student_identifier' => mb_strtoupper(trim($this->string('student_identifier')->toString()))]);
        }

        if ($this->filled('email')) {
            $this->merge(['email' => mb_strtolower(trim($this->string('email')->toString()))]);
        }
    }

    /** @return array<string, array<mixed>> */
    public function rules(): array
    {
        $schoolId = $this->route('school')?->getKey();

        return [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'email' => ['required', 'email:rfc', 'max:255', 'unique:users,email'],
            'student_identifier' => [
                'required', 'string', 'max:80',
                Rule::unique('school_student_identifiers', 'identifier')->where('school_id', $schoolId),
            ],
        ];
    }
}
