<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Auth\StudentLoginRequest;
use App\Http\Requests\Api\V1\Students\ChangeStudentPasswordRequest;
use App\Http\Resources\Api\V1\Identity\UserResource;
use App\Models\Domain\Enrollments\Models\Enrollment;
use App\Models\Domain\Schools\Models\School;
use App\Models\Domain\Students\Models\StudentIdentifier;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;

class StudentSessionController extends Controller
{
    public function store(StudentLoginRequest $request): JsonResponse
    {
        /** @var School $school */
        $school = $request->attributes->get('current_school');
        $settings = $school->authSettings;
        $identifier = trim($request->validated('identifier'));
        $isEmail = filter_var($identifier, FILTER_VALIDATE_EMAIL) !== false;
        $user = null;

        if ($settings->student_accounts_enabled && $isEmail && $settings->student_email_login_enabled) {
            $user = User::query()->where('email', Str::lower($identifier))->first();
        } elseif ($settings->student_accounts_enabled && ! $isEmail && $settings->student_identifier_login_enabled) {
            $studentIdentifier = StudentIdentifier::query()
                ->where('school_id', $school->getKey())
                ->where('identifier', Str::upper($identifier))
                ->where('is_active', true)
                ->with('student.profile.user')
                ->first();
            $user = $studentIdentifier?->student?->profile?->user;
        }

        $profile = $user?->studentProfile;
        $valid = $user !== null
            && $user->is_active
            && $profile?->status === 'active'
            && Enrollment::query()
                ->where('school_id', $school->getKey())
                ->where('student_id', $profile->student_id)
                ->where('status', 'active')
                ->exists()
            && Hash::check($request->validated('password'), $user->password);

        $this->recordLoginAttempt($request, $school, $identifier, $user, $valid);

        if (! $valid) {
            return response()->json(['message' => 'Identifiants invalides ou accès indisponible.'], 401);
        }

        $token = $user->createToken(
            $request->validated('device_name', 'student-portal'),
            ['student:portal'],
            now()->addMinutes((int) config('sanctum.expiration', 10080)),
        );

        return response()->json([
            'access_token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $token->accessToken->expires_at,
            'must_change_password' => $user->must_change_password,
            'user' => UserResource::make($user),
        ]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $user = $request->user('sanctum');
        $token = PersonalAccessToken::findToken((string) $request->bearerToken());
        if ($token?->tokenable_id === $user->getKey() && $token->tokenable_type === $user->getMorphClass()) {
            $token->delete();
        }

        return response()->json(['message' => 'Déconnexion réussie.']);
    }

    public function sessions(Request $request): JsonResponse
    {
        $user = $request->user('sanctum');
        abort_unless($user->tokenCan('student:portal'), 403);

        return response()->json($user->tokens()
            ->latest('created_at')
            ->get(['id', 'name', 'last_used_at', 'created_at', 'expires_at']));
    }

    public function revokeSession(Request $request, string $schoolSlug, string $tokenId): JsonResponse
    {
        $user = $request->user('sanctum');
        abort_unless($user->tokenCan('student:portal'), 403);
        $token = $user->tokens()->whereKey($tokenId)->firstOrFail();
        $token->delete();

        return response()->json(['message' => 'Session révoquée.']);
    }

    public function loginHistory(Request $request): JsonResponse
    {
        $user = $request->user('sanctum');
        abort_unless($user->tokenCan('student:portal'), 403);
        $school = $request->attributes->get('current_school');

        return response()->json(DB::table('student_login_events')
            ->where('school_id', $school->getKey())
            ->where('user_id', $user->getKey())
            ->latest('created_at')
            ->limit(100)
            ->get(['id', 'result', 'ip_address', 'user_agent', 'created_at']));
    }

    public function updatePassword(ChangeStudentPasswordRequest $request): JsonResponse
    {
        $user = $request->user('sanctum');
        $validated = $request->validated();

        if (! $user->must_change_password && ! Hash::check($validated['current_password'], $user->password)) {
            return response()->json(['message' => 'Le mot de passe actuel est incorrect.'], 422);
        }

        $user->forceFill(['password' => $validated['password'], 'must_change_password' => false])->save();
        $currentTokenId = PersonalAccessToken::findToken((string) $request->bearerToken())?->getKey();
        $user->tokens()->when($currentTokenId, fn ($query) => $query->where('id', '!=', $currentTokenId))->delete();

        return response()->json(['message' => 'Mot de passe modifié.']);
    }

    private function recordLoginAttempt(
        Request $request,
        School $school,
        string $identifier,
        ?User $user,
        bool $successful,
    ): void {
        DB::table('student_login_events')->insert([
            'id' => (string) Str::uuid(),
            'school_id' => $school->getKey(),
            'user_id' => $user?->getKey(),
            'identifier_hash' => hash_hmac('sha256', Str::lower($identifier), (string) config('app.key')),
            'result' => $successful ? 'success' : 'failure',
            'ip_address' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 1000),
            'created_at' => now(),
        ]);
    }
}
