<?php

namespace App\Application\Actions\Identity;

use App\Application\DTOs\Identity\RegisterUserData;
use App\Models\User;
use App\Notifications\EmailVerificationCodeNotification;
use App\Repositories\Contracts\Identity\EmailVerificationCodeRepositoryInterface;
use App\Repositories\Contracts\Identity\UserRepositoryInterface;

final readonly class RegisterUserAction
{
    public function __construct(
        private UserRepositoryInterface $users,
        private EmailVerificationCodeRepositoryInterface $verificationCodes,
    ) {}

    public function handle(RegisterUserData $data): User
    {
        $user = $this->users->create([
            'name' => $data->name,
            'email' => $data->email,
            'password' => $data->password,
        ]);

        $code = $this->verificationCodes->issueFor($user);
        $user->notify(new EmailVerificationCodeNotification($code));

        return $user;
    }
}
