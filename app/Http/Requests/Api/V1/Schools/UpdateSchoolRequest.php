<?php

namespace App\Http\Requests\Api\V1\Schools;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSchoolRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<mixed>> */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'slug' => ['sometimes', 'required', 'string', 'alpha_dash', 'max:100', Rule::unique('schools', 'slug')->ignore($this->route('school'))],
            'school_type' => ['sometimes', 'nullable', 'string', 'max:100'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:50'],
            'email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'website' => ['sometimes', 'nullable', 'url', 'max:255'],
            'address_line' => ['sometimes', 'nullable', 'string', 'max:255'],
            'city' => ['sometimes', 'nullable', 'string', 'max:100'],
            'commune' => ['sometimes', 'nullable', 'string', 'max:100'],
            'department' => ['sometimes', 'nullable', 'string', 'max:100'],
            'country' => ['sometimes', 'required', 'string', 'max:100'],
            'director_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'director_phone' => ['sometimes', 'nullable', 'string', 'max:50'],
            'director_email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'promoter_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'promoter_phone' => ['sometimes', 'nullable', 'string', 'max:50'],
            'promoter_email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'logo' => ['sometimes', 'nullable', 'image', 'max:2048'],
        ];
    }
}
