<?php

namespace Tests\Feature\Identity;

use App\Models\EmailVerificationCode;
use App\Models\User;
use App\Notifications\EmailVerificationCodeNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RegisteredUserControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_registration_creates_user_and_sends_verification_code(): void
    {
        Notification::fake();

        $this->postJson('/api/v1/register', [
            'name' => 'Taylor Doe',
            'email' => 'taylor@example.test',
            'password' => 'Correct-Horse-Battery-9',
            'password_confirmation' => 'Correct-Horse-Battery-9',
        ])
            ->assertCreated()
            ->assertJsonPath('user.email', 'taylor@example.test')
            ->assertJsonPath('message', 'Un code de vérification a été envoyé à cette adresse email.');

        $user = User::query()->where('email', 'taylor@example.test')->firstOrFail();
        $verificationCode = EmailVerificationCode::query()->where('user_id', $user->getKey())->firstOrFail();

        $this->assertModelExists($user);
        Notification::assertSentTo(
            $user,
            EmailVerificationCodeNotification::class,
            fn (EmailVerificationCodeNotification $notification): bool => Hash::check(
                $notification->code,
                $verificationCode->code_hash,
            ),
        );
    }
}
