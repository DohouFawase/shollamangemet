<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Auth\StudentLoginRequest;
use App\Http\Resources\Api\V1\Identity\UserResource;
use App\Models\Domain\Schools\Models\School;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ParentSessionController extends Controller
{
    public function store(StudentLoginRequest $request): JsonResponse
    {
        /** @var School $school */
        $school = $request->attributes->get('current_school');
        $user = User::query()->where('email', Str::lower(trim($request->validated('identifier'))))->first();
        $profile = $user?->parentProfile;
        $linkedChildHasActiveEnrollment = $profile?->studentLinks()
            ->where('parent_students.status', 'active')
            ->whereHas('student.enrollments', fn ($query) => $query
                ->where('school_id', $school->getKey())->where('status', 'active'))
            ->exists();

        $valid = filter_var($request->validated('identifier'), FILTER_VALIDATE_EMAIL) !== false
            && $user !== null
            && $user->is_active
            && $profile?->status === 'active'
            && $profile?->portal_enabled
            && $user->hasVerifiedEmail()
            && $linkedChildHasActiveEnrollment
            && Hash::check($request->validated('password'), $user->password);

        if (! $valid) {
            return response()->json(['message' => 'Identifiants invalides ou accès indisponible.'], 401);
        }

        $token = $user->createToken(
            $request->validated('device_name', 'parent-portal'),
            ['parent:portal'],
            now()->addMinutes((int) config('sanctum.expiration', 10080)),
        );

        return response()->json([
            'access_token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $token->accessToken->expires_at,
            'user' => UserResource::make($user),
        ]);
    }
}
