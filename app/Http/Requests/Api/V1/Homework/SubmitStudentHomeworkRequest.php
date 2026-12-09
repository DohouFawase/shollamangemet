<?php

namespace App\Http\Requests\Api\V1\Homework;

use Illuminate\Foundation\Http\FormRequest;

class SubmitStudentHomeworkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('sanctum')?->studentProfile?->status === 'active';
    }

    /** @return array<string, array<mixed>> */
    public function rules(): array
    {
        return [
            'body' => ['nullable', 'string', 'max:20000', 'required_without:file'],
            'file' => ['nullable', 'file', 'max:10240', 'required_without:body'],
        ];
    }
}
