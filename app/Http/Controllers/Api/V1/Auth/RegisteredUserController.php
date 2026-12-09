<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Application\Actions\Identity\RegisterUserAction;
use App\Application\DTOs\Identity\RegisterUserData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Auth\RegisterRequest;
use App\Http\Resources\Api\V1\Identity\UserResource;
use Illuminate\Http\JsonResponse;

class RegisteredUserController extends Controller
{
    public function store(RegisterRequest $request, RegisterUserAction $action): JsonResponse
    {
        $data = $request->safe()->only(['name', 'email', 'password']);
        $user = $action->handle(new RegisterUserData($data['name'], $data['email'], $data['password']));

        return response()->json([
            'user' => UserResource::make($user),
            'message' => 'Un code de vérification a été envoyé à cette adresse email.',
        ], 201);
    }
}
