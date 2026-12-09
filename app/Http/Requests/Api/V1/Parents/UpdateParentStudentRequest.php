<?php

namespace App\Http\Requests\Api\V1\Parents;

use App\Support\AccessControl\ParentStudentAccessService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateParentStudentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user('api')?->can('parents.manage') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $permissions = [];
        foreach (ParentStudentAccessService::PERMISSIONS as $permission) {
            $permissions["permissions.{$permission}"] = ['sometimes', 'boolean'];
        }

        return array_merge([
            'relationship_type' => ['sometimes', Rule::in(['father', 'mother', 'guardian', 'other'])],
            'relationship_details' => ['sometimes', 'nullable', 'string', 'max:255'],
            'is_primary_contact' => ['sometimes', 'boolean'],
            'reason' => ['nullable', 'string', 'max:500'],
            'permissions' => ['sometimes', 'array:grades,bulletins,attendance,finance,homework,documents'],
        ], $permissions);
    }
}
