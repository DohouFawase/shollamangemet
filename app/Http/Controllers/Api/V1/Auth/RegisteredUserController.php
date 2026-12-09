<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Auth\RegisterRequest;
use App\Http\Resources\Api\V1\Identity\UserResource;
use App\Models\EmailVerificationCode;
use App\Models\User;
use App\Notifications\EmailVerificationCodeNotification;
use Illuminate\Http\JsonResponse;

class RegisteredUserController extends Controller
{
    public function store(RegisterRequest $request): JsonResponse
    {
        $user = User::create($request->safe()->only(['name', 'email', 'password']));
        $code = EmailVerificationCode::issueFor($user);
        $user->notify(new EmailVerificationCodeNotification($code));

        return response()->json([
            'user' => UserResource::make($user),
            'message' => 'Un code de vérification a été envoyé à cette adresse email.',
        ], 201);
    }
}
