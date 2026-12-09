<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Auth\ResendEmailVerificationCodeRequest;
use App\Http\Requests\Api\V1\Auth\VerifyEmailCodeRequest;
use App\Models\EmailVerificationCode;
use App\Models\User;
use App\Notifications\EmailVerificationCodeNotification;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class EmailVerificationController extends Controller
{
    public function verify(VerifyEmailCodeRequest $request): JsonResponse
    {
        $user = User::where('email', $request->validated('email'))->first();

        $isVerified = DB::transaction(function () use ($user, $request): bool {
            $verificationCode = $user === null
                ? null
                : EmailVerificationCode::where('user_id', $user->getKey())->lockForUpdate()->first();

            if (
                $verificationCode === null
                || $verificationCode->expires_at->isPast()
                || $verificationCode->attempts >= 5
            ) {
                return false;
            }

            if (! Hash::check($request->validated('otp'), $verificationCode->code_hash)) {
                $verificationCode->increment('attempts');

                return false;
            }

            if ($user->markEmailAsVerified()) {
                event(new Verified($user));
            }

            $verificationCode->delete();

            return true;
        });

        if (! $isVerified) {
            throw ValidationException::withMessages([
                'otp' => ['Le code est invalide ou expiré. Demande un nouveau code.'],
            ]);
        }

        return response()->json(['message' => 'Adresse email vérifiée.']);
    }

    public function resend(ResendEmailVerificationCodeRequest $request): JsonResponse
    {
        $user = User::where('email', $request->validated('email'))->first();

        if ($user !== null && ! $user->hasVerifiedEmail()) {
            $code = EmailVerificationCode::issueFor($user);
            $user->notify(new EmailVerificationCodeNotification($code));
        }

        return response()->json([
            'message' => 'Si le compte existe et doit être vérifié, un nouveau code a été envoyé.',
        ]);
    }
}
