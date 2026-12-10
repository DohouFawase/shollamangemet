<?php

namespace App\Http\Controllers\Api\V1\Notifications;

use App\Http\Controllers\Controller;
use App\Models\Domain\Schools\Models\School;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationInboxController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $school = $this->school($request);
        $filters = $request->validate([
            'unread' => ['sometimes', 'boolean'],
            'type' => ['sometimes', 'string', 'max:80'],
            'per_page' => ['sometimes', 'integer', 'between:1,100'],
        ]);
        $notifications = $request->user()->notifications()->where('data->school_id', $school->getKey())
            ->when(($filters['unread'] ?? false) === true, fn ($query) => $query->whereNull('read_at'))
            ->when(isset($filters['type']), fn ($query) => $query->where('data->type', $filters['type']))
            ->latest()->paginate($filters['per_page'] ?? 30);

        return response()->json($notifications);
    }

    public function unreadCount(Request $request): JsonResponse
    {
        $count = $request->user()->unreadNotifications()->where('data->school_id', $this->school($request)->getKey())->count();

        return response()->json(['unread_count' => $count]);
    }

    public function markRead(Request $request, string $notificationId): JsonResponse
    {
        $notification = $request->user()->notifications()->where('data->school_id', $this->school($request)->getKey())->findOrFail($notificationId);
        $notification->markAsRead();

        return response()->json(['message' => 'Notification marquée comme lue.']);
    }

    public function markAllRead(Request $request): JsonResponse
    {
        $request->user()->unreadNotifications()->where('data->school_id', $this->school($request)->getKey())->update(['read_at' => now()]);

        return response()->json(['message' => 'Toutes les notifications ont été marquées comme lues.']);
    }

    private function school(Request $request): School
    {
        $school = $request->attributes->get('current_school') ?? $request->route('school');

        if ($school instanceof School) {
            return $school;
        }

        return School::query()->findOrFail($school);
    }
}
