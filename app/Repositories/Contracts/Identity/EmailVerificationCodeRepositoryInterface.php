<?php

namespace App\Repositories\Contracts\Identity;

use App\Models\User;

interface EmailVerificationCodeRepositoryInterface
{
    public function issueFor(User $user): string;
}
