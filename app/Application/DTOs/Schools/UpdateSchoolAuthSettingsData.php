<?php

namespace App\Application\DTOs\Schools;

final readonly class UpdateSchoolAuthSettingsData
{
    public function __construct(
        public ?bool $studentIdentifierLoginEnabled = null,
        public ?bool $studentEmailLoginEnabled = null,
        public ?bool $studentAccountsEnabled = null,
        public ?bool $temporaryPasswordChangeRequired = null,
        public ?bool $homeworkSubmissionsEnabled = null,
    ) {}

    /** @return array<string, bool> */
    public function toAttributes(): array
    {
        return array_filter([
            'student_identifier_login_enabled' => $this->studentIdentifierLoginEnabled,
            'student_email_login_enabled' => $this->studentEmailLoginEnabled,
            'student_accounts_enabled' => $this->studentAccountsEnabled,
            'temporary_password_change_required' => $this->temporaryPasswordChangeRequired,
            'homework_submissions_enabled' => $this->homeworkSubmissionsEnabled,
        ], fn (?bool $value): bool => $value !== null);
    }
}
