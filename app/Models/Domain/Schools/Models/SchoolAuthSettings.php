<?php

namespace App\Models\Domain\Schools\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SchoolAuthSettings extends Model
{
    protected $primaryKey = 'school_id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'school_id', 'student_identifier_login_enabled', 'student_email_login_enabled',
        'student_accounts_enabled', 'temporary_password_change_required', 'homework_submissions_enabled',
    ];

    protected function casts(): array
    {
        return [
            'student_identifier_login_enabled' => 'boolean',
            'student_email_login_enabled' => 'boolean',
            'student_accounts_enabled' => 'boolean',
            'temporary_password_change_required' => 'boolean',
            'homework_submissions_enabled' => 'boolean',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }
}
