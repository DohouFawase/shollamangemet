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
        $preferences = NotificationPreference::query()->where('school_id', $school->getKey())
            ->where('user_id', $request->user()->getKey())->orderBy('notification_type')->get();

        return response()->json(NotificationPreferenceResource::collection($preferences));
    }

    public function update(Request $request, School $school, string $notificationType): JsonResponse
    {
        abort_unless(in_array($notificationType, ['attendance', 'grades', 'homework', 'finance', 'announcements'], true), 404);
        $data = $request->validate([
            'channels' => ['required', 'array'],
            'channels.*' => ['required', 'distinct', Rule::in(['internal', 'email'])],
        ]);
        $preference = NotificationPreference::query()->updateOrCreate(
            ['school_id' => $school->getKey(), 'user_id' => $request->user()->getKey(), 'notification_type' => $notificationType],
            ['channels' => array_values(array_unique($data['channels']))],
        );

        return response()->json(NotificationPreferenceResource::make($preference));
    }
}
