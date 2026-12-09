<?php

namespace App\Http\Requests\Api\V1\Homework;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreClassJournalEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('api')?->can('homework.create') ?? false;
    }

    /** @return array<string, array<mixed>> */
    public function rules(): array
    {
        $schoolId = $this->route('school')?->getKey();

        return [
            'school_class_id' => ['required', 'uuid', Rule::exists('school_classes', 'id')->where('school_id', $schoolId)->where('status', 'active')],
            'subject_id' => ['required', 'uuid', Rule::exists('subjects', 'id')->where('school_id', $schoolId)->where('status', 'active')],
            'studied_on' => ['required', 'date'],
            'lesson' => ['required', 'string', 'max:12000'],
            'observations' => ['sometimes', 'nullable', 'string', 'max:4000'],
        ];
    }
}
