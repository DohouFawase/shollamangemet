<?php

namespace App\Http\Requests\Api\V1\Enrollments;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEnrollmentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user('api')?->can('enrollments.manage') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'school_class_id' => ['sometimes', 'required', 'uuid'],
            'reason' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'registration_fee_amount' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:100000000'],
            'registration_fee_status' => ['sometimes', Rule::in(['not_recorded', 'pending', 'waived'])],
        ];
    }
}
