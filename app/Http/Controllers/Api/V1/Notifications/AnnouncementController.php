<?php

namespace App\Http\Controllers\Api\V1\Notifications;

use App\Http\Controllers\Controller;
use App\Models\Domain\Notifications\Models\SchoolAnnouncement;
use App\Models\Domain\Parents\Models\ParentProfile;
use App\Models\Domain\Schools\Models\School;
use App\Models\Domain\Schools\Models\SchoolMembership;
use App\Models\Domain\Students\Models\StudentProfile;
use App\Support\Notifications\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AnnouncementController extends Controller
{
    public function index(Request $request, School $school): JsonResponse
    {
        $user = $request->user();
        $audiences = ['all'];
        if (SchoolMembership::query()->where('school_id', $school->getKey())->where('user_id', $user->getKey())->where('status', 'active')->exists()) {
            $audiences[] = 'staff';
        }
        if (ParentProfile::query()->where('user_id', $user->getKey())->where('status', 'active')
            ->whereHas('studentLinks', fn ($links) => $links->where('status', 'active')
                ->whereHas('student.enrollments', fn ($enrollments) => $enrollments->where('school_id', $school->getKey())))->exists()) {
            $audiences[] = 'parents';
        }
        if (StudentProfile::query()->where('user_id', $user->getKey())->where('status', 'active')
            ->whereHas('student.enrollments', fn ($enrollments) => $enrollments->where('school_id', $school->getKey()))->exists()) {
            $audiences[] = 'students';
        }
        $announcements = SchoolAnnouncement::query()->where('school_id', $school->getKey())->where('status', 'published')
            ->whereIn('audience', $audiences)
            ->latest('published_at')->paginate(25);

        return response()->json($announcements);
    }

    public function store(Request $request, School $school, NotificationService $notifications): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'body' => ['required', 'string', 'max:10000'],
            'audience' => ['sometimes', Rule::in(['all', 'parents', 'staff', 'students'])],
        ]);
        $announcement = SchoolAnnouncement::query()->create([
            ...$data, 'school_id' => $school->getKey(), 'author_user_id' => $request->user()->getKey(),
            'audience' => $data['audience'] ?? 'all', 'status' => 'published', 'published_at' => now(),
        ]);
        $users = collect();
        if (in_array($announcement->audience, ['all', 'staff'], true)) {
            $users = $users->concat(SchoolMembership::query()->where('school_id', $school->getKey())->where('status', 'active')->with('user')->get()->pluck('user')->filter());
        }
        if (in_array($announcement->audience, ['all', 'parents'], true)) {
            $parents = ParentProfile::query()->where('status', 'active')->where('portal_enabled', true)
                ->whereHas('studentLinks', fn ($links) => $links->where('status', 'active')
                    ->whereHas('student.enrollments', fn ($enrollments) => $enrollments->where('school_id', $school->getKey())->whereIn('status', ['active', 'completed'])))
                ->with('user')->get()->pluck('user')->filter();
            $users = $users->concat($parents);
        }
        if (in_array($announcement->audience, ['all', 'students'], true)) {
            $students = StudentProfile::query()->where('status', 'active')
                ->whereHas('student.enrollments', fn ($enrollments) => $enrollments->where('school_id', $school->getKey())->whereIn('status', ['active', 'completed']))
                ->with('user')->get()->pluck('user')->filter();
            $users = $users->concat($students);
        }
        $notifications->notifyUsers($users, $school, 'announcements', [
            'type' => 'school_announcement', 'announcement_id' => $announcement->getKey(),
            'title' => $announcement->title, 'body' => $announcement->body, 'message' => $announcement->body,
        ]);

        return response()->json($announcement, 201);
    }
}
