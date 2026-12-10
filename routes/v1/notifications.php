<?php

use App\Http\Controllers\Api\V1\Notifications\AnnouncementController;
use App\Http\Controllers\Api\V1\Notifications\NotificationInboxController;
use App\Http\Controllers\Api\V1\Notifications\NotificationPreferenceController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/schools/{school}')->middleware(['auth:api', 'school.context'])->group(function (): void {
    Route::get('/notifications', [NotificationInboxController::class, 'index'])->middleware('permission:notifications.view,api');
    Route::get('/notifications/unread-count', [NotificationInboxController::class, 'unreadCount'])->middleware('permission:notifications.view,api');
    Route::patch('/notifications/read-all', [NotificationInboxController::class, 'markAllRead'])->middleware('permission:notifications.view,api');
    Route::patch('/notifications/{notificationId}/read', [NotificationInboxController::class, 'markRead'])->middleware('permission:notifications.view,api');

    Route::get('/notification-preferences', [NotificationPreferenceController::class, 'index']);
    Route::put('/notification-preferences/{notificationType}', [NotificationPreferenceController::class, 'update']);
    Route::get('/announcements', [AnnouncementController::class, 'index'])->middleware('permission:notifications.view,api');
    Route::post('/announcements', [AnnouncementController::class, 'store'])->middleware('permission:notifications.manage,api');
});
