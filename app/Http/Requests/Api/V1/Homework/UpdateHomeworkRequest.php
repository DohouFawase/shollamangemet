<?php

namespace App\Http\Requests\Api\V1\Homework;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateHomeworkRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user('api')?->can('homework.update') ?? false;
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
            'school_class_id' => ['sometimes', 'required', 'uuid', Rule::exists('school_classes', 'id')->where('school_id', $schoolId)->where('status', 'active')],
            'subject_id' => ['sometimes', 'required', 'uuid', Rule::exists('subjects', 'id')->where('school_id', $schoolId)->where('status', 'active')],
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'instructions' => ['sometimes', 'required', 'string', 'max:20000'],
            'due_at' => ['sometimes', 'nullable', 'date'],
            'allow_submissions' => ['sometimes', 'boolean'],
            'status' => ['sometimes', Rule::in(['draft', 'published'])],
        ];
    }
}
