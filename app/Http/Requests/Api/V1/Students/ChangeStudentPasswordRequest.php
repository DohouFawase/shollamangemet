<?php

namespace App\Http\Requests\Api\V1\Students;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class ChangeStudentPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('sanctum')?->tokenCan('student:portal')
            && $this->user('sanctum')?->studentProfile?->status === 'active';
    }

    /** @return array<string, array<mixed>> */
    public function rules(): array
    {
        $currentPasswordRules = $this->user('sanctum')?->must_change_password
            ? ['nullable', 'string']
            : ['required', 'string'];

        return [
            'current_password' => $currentPasswordRules,
            'password' => ['required', 'confirmed', Password::min(10)->letters()->numbers()],
            'password_confirmation' => ['required', 'same:password'],
        ];
    }
}
