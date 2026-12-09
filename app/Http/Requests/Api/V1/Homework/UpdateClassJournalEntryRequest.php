<?php

namespace App\Http\Requests\Api\V1\Homework;

use Illuminate\Foundation\Http\FormRequest;

class UpdateClassJournalEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('api')?->can('homework.update') ?? false;
    }

    /** @return array<string, array<mixed>> */
    public function rules(): array
    {
        return [
            'studied_on' => ['sometimes', 'required', 'date'],
            'lesson' => ['sometimes', 'required', 'string', 'max:12000'],
            'observations' => ['sometimes', 'nullable', 'string', 'max:4000'],
        ];
    }
}
