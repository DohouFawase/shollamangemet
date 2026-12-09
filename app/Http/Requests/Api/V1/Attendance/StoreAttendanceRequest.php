<?php

namespace App\Http\Requests\Api\V1\Attendance;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAttendanceRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user('api')?->can('attendance.record') ?? false;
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
            'enrollment_id' => ['required', 'uuid', Rule::exists('enrollments', 'id')->where('school_id', $schoolId)->where('status', 'active')],
            'attendance_date' => ['required', 'date'],
            'status' => ['required', Rule::in(['present', 'absent', 'late'])],
            'occurred_at' => ['sometimes', 'nullable', 'date'],
            'late_minutes' => ['required_if:status,late', 'nullable', 'integer', 'between:1,600'],
            'early_departure_at' => ['sometimes', 'nullable', 'date'],
            'absence_reason' => ['required_if:status,absent', 'nullable', 'string', 'max:2000'],
            'note' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'justification_document_id' => ['sometimes', 'nullable', 'uuid', Rule::exists('documents', 'id')->where('school_id', $schoolId)],
        ];
    }
}
