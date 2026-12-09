<?php

namespace App\Http\Requests\Api\V1\Attendance;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAttendanceRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user('api')?->can('attendance.update') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['sometimes', Rule::in(['present', 'absent', 'late'])],
            'occurred_at' => ['sometimes', 'nullable', 'date'],
            'late_minutes' => ['required_if:status,late', 'sometimes', 'nullable', 'integer', 'between:1,600'],
            'early_departure_at' => ['sometimes', 'nullable', 'date'],
            'absence_reason' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'note' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'justification_document_id' => ['sometimes', 'nullable', 'uuid', Rule::exists('documents', 'id')],
        ];
    }
}
