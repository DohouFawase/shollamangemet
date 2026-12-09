<?php

namespace App\Repositories\Eloquent\Identity;

use App\Models\EmailVerificationCode;
use App\Models\User;
use App\Repositories\Contracts\Identity\EmailVerificationCodeRepositoryInterface;

final class EloquentEmailVerificationCodeRepository implements EmailVerificationCodeRepositoryInterface
{
    public function issueFor(User $user): string
    {
        return EmailVerificationCode::issueFor($user);
    }
}
