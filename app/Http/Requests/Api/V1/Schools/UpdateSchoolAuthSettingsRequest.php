<?php

namespace App\Http\Requests\Api\V1\Schools;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSchoolAuthSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('api')?->can('schools.update') ?? false;
    }

    /** @return array<string, array<mixed>> */
    public function rules(): array
    {
        return [
            'student_identifier_login_enabled' => ['sometimes', 'boolean'],
            'student_email_login_enabled' => ['sometimes', 'boolean'],
            'student_accounts_enabled' => ['sometimes', 'boolean'],
            'temporary_password_change_required' => ['sometimes', 'boolean'],
            'homework_submissions_enabled' => ['sometimes', 'boolean'],
        ];
    }
}
