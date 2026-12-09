<?php

namespace App\Http\Controllers\Api\V1\Parents;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\Parents\ParentProfileResource;
use App\Models\Domain\Parents\Models\ParentProfile;
use App\Models\Domain\Schools\Models\School;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ParentProfileController extends Controller
{
    public function index(School $school): JsonResponse
    {
        $profiles = ParentProfile::query()
            ->whereHas('studentLinks.student.enrollments', fn ($query) => $query->where('school_id', $school->getKey()))
            ->with(['user', 'studentLinks' => fn ($query) => $query->whereHas('student.enrollments', fn ($enrollments) => $enrollments->where('school_id', $school->getKey()))])
            ->withCount(['studentLinks as children_count' => fn ($query) => $query->where('status', 'active')->whereHas('student.enrollments', fn ($enrollments) => $enrollments->where('school_id', $school->getKey())->where('status', 'active'))])
            ->get();

        return response()->json(ParentProfileResource::collection($profiles));
    }

    public function store(Request $request, School $school): JsonResponse
    {
        $data = $request->validate([
            'user_id' => ['required', 'uuid', Rule::exists('users', 'id')],
            'phone' => ['sometimes', 'nullable', 'string', 'max:50'],
            'address' => ['sometimes', 'nullable', 'string', 'max:255'],
            'profession' => ['sometimes', 'nullable', 'string', 'max:150'],
            'portal_enabled' => ['sometimes', 'boolean'],
        ]);
        $user = User::query()->findOrFail($data['user_id']);
        abort_if($user->studentProfile()->exists(), 422, 'Un compte élève ne peut pas être utilisé comme parent.');
        unset($data['user_id']);
        $profile = ParentProfile::query()->updateOrCreate(
            ['user_id' => $user->getKey()],
            [...$data, 'status' => 'active'],
        );
        $profile->load('user');

        return response()->json(ParentProfileResource::make($profile), 201);
    }

    public function show(School $school, ParentProfile $parentProfile): JsonResponse
    {
        $this->ensureProfileBelongsToSchool($school, $parentProfile);

        return response()->json(ParentProfileResource::make($parentProfile->load('user')));
    }

    public function update(Request $request, School $school, ParentProfile $parentProfile): JsonResponse
    {
        $this->ensureProfileBelongsToSchool($school, $parentProfile);
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($parentProfile->user_id)],
            'phone' => ['sometimes', 'nullable', 'string', 'max:50'],
            'address' => ['sometimes', 'nullable', 'string', 'max:255'],
            'profession' => ['sometimes', 'nullable', 'string', 'max:150'],
            'status' => ['sometimes', Rule::in(['active', 'inactive'])],
            'portal_enabled' => ['sometimes', 'boolean'],
        ]);
        DB::transaction(function () use ($data, $parentProfile): void {
            $userData = collect($data)->only(['name', 'email'])->all();
            if ($userData !== []) {
                if (isset($userData['email']) && $userData['email'] !== $parentProfile->user->email) {
                    $userData['email_verified_at'] = null;
                }
                $parentProfile->user()->update($userData);
            }
            $parentProfile->update(collect($data)->except(['name', 'email'])->all());
            if (($data['status'] ?? null) === 'inactive' || ($data['portal_enabled'] ?? true) === false) {
                $parentProfile->user?->tokens()->where('abilities', 'like', '%parent:portal%')->delete();
            }
        });

        return response()->json(ParentProfileResource::make($parentProfile->refresh()->load('user')));
    }

    public function destroy(School $school, ParentProfile $parentProfile): JsonResponse
    {
        $this->ensureProfileBelongsToSchool($school, $parentProfile);
        $parentProfile->update(['status' => 'inactive', 'portal_enabled' => false]);
        $parentProfile->user?->tokens()->where('abilities', 'like', '%parent:portal%')->delete();

        return response()->json(['message' => 'Accès du parent désactivé.']);
    }

    private function ensureProfileBelongsToSchool(School $school, ParentProfile $parentProfile): void
    {
        abort_unless($parentProfile->studentLinks()->whereHas('student.enrollments', fn ($query) => $query->where('school_id', $school->getKey()))->exists(), 404);
    }
}
