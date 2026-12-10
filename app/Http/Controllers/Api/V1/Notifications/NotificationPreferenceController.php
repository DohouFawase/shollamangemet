<?php

namespace App\Http\Controllers\Api\V1\Notifications;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\Notifications\NotificationPreferenceResource;
use App\Models\Domain\Notifications\Models\NotificationPreference;
use App\Models\Domain\Schools\Models\School;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class NotificationPreferenceController extends Controller
{
    public function index(Request $request, School $school): JsonResponse
    {
        return $this->preferences($request, $school);
    }

    public function indexPortal(Request $request): JsonResponse
    {
        return $this->preferences($request, $this->currentSchool($request));
    }

    public function updatePortal(Request $request, string $notificationType): JsonResponse
    {
        return $this->savePreference($request, $this->currentSchool($request), $notificationType);
    }

    public function update(Request $request, School $school, string $notificationType): JsonResponse
    {
        return $this->savePreference($request, $school, $notificationType);
    }

    private function preferences(Request $request, School $school): JsonResponse
    {
        $stored = NotificationPreference::query()->where('school_id', $school->getKey())
            ->where('user_id', $request->user()->getKey())->get()->keyBy('notification_type');
        $categories = collect(['attendance', 'grades', 'homework', 'finance', 'announcements'])
            ->map(fn (string $category) => [
                'notification_type' => $category,
                'channels' => $stored->get($category)?->channels ?? ['internal'],
            ]);

        return response()->json(['supported_channels' => ['internal', 'email'], 'preferences' => $categories]);
    }

    private function savePreference(Request $request, School $school, string $notificationType): JsonResponse
    {
        abort_unless(in_array($notificationType, ['attendance', 'grades', 'homework', 'finance', 'announcements'], true), 404);
        $data = $request->validate([
            'channels' => ['present', 'array'],
            'channels.*' => ['required', 'distinct', Rule::in(['internal', 'email'])],
        ]);
        $preference = NotificationPreference::query()->updateOrCreate(
            ['school_id' => $school->getKey(), 'user_id' => $request->user()->getKey(), 'notification_type' => $notificationType],
            ['channels' => array_values(array_unique($data['channels']))],
        );

        return response()->json(NotificationPreferenceResource::make($preference));
    }

    private function currentSchool(Request $request): School
    {
        $school = $request->attributes->get('current_school');
        abort_unless($school instanceof School, 404);

        return $school;
    }
}
