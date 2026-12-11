<?php

namespace App\Http\Requests\Api\V1\Schools;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSchoolRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'alpha_dash', 'max:100', Rule::unique('schools', 'slug')],
            'school_type' => ['sometimes', 'nullable', 'string', Rule::in(['primary', 'secondary', 'university', 'higher_institute'])],
        ];
    }
}
