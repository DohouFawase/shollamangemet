<?php

namespace App\Http\Requests\Api\V1\Homework;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MarkHomeworkCompletionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('sanctum')?->studentProfile?->status === 'active';
    }

    /** @return array<string, array<mixed>> */
    public function rules(): array
    {
        return [
            'completion_status' => ['required', Rule::in(['done', 'not_done'])],
            'completion_note' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ];
    }
}
