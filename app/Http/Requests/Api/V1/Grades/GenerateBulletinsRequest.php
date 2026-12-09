<?php

namespace App\Http\Requests\Api\V1\Grades;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GenerateBulletinsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('api')?->can('bulletins.generate') ?? false;
    }

    /** @return array<string, array<mixed>> */
    public function rules(): array
    {
        $schoolId = $this->route('school')?->getKey();
        $yearId = $this->route('academicYearId');

        return [
            'academic_period_id' => ['required', 'uuid', Rule::exists('academic_periods', 'id')->where('school_id', $schoolId)->where('academic_year_id', $yearId)],
            'school_class_id' => ['required', 'uuid', Rule::exists('school_classes', 'id')->where('school_id', $schoolId)->where('academic_year_id', $yearId)],
        ];
    }
}
