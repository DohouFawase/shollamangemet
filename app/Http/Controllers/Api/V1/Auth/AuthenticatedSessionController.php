<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Auth\LoginRequest;
use App\Http\Resources\Api\V1\Identity\UserResource;
use App\Models\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tymon\JWTAuth\Exceptions\JWTException;

class AuthenticatedSessionController extends Controller
{
    public function store(LoginRequest $request): JsonResponse
    {
        $user = User::where('email', $request->validated('email'))->first();

        if ($user === null || ! Hash::check($request->validated('password'), $user->password)) {
            throw new AuthenticationException('The provided credentials are incorrect.');
        }

        if (! $user->hasVerifiedEmail()) {
            return response()->json(['message' => 'Vérifie ton adresse email avant de te connecter.'], 403);
        }

        return $this->respondWithToken(Auth::guard('api')->login($user), $user);
    }

    public function destroy(): JsonResponse
    {
        Auth::guard('api')->logout();

        return response()->json(['message' => 'Déconnexion réussie.']);
    }

    public function refresh(): JsonResponse
    {
        try {
            $token = Auth::guard('api')->refresh();
        } catch (JWTException) {
            return response()->json(['message' => 'Le jeton ne peut plus être renouvelé.'], 401);
        }

        return $this->respondWithToken($token);
    }

    private function respondWithToken(string $token, ?User $user = null): JsonResponse
    {
        $response = [
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => (int) config('jwt.ttl') * 60,
        ];

        if ($user !== null) {
            $response['user'] = UserResource::make($user);
        }

        return response()->json($response);
    }
}
