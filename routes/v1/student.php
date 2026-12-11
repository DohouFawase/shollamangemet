<?php

use App\Http\Controllers\Api\V1\Auth\StudentSessionController;
use App\Http\Controllers\Api\V1\Notifications\NotificationInboxController;
use App\Http\Controllers\Api\V1\Notifications\NotificationPreferenceController;
use App\Http\Controllers\Api\V1\Students\StudentAccountController;
use App\Http\Controllers\Api\V1\Students\StudentController;
use App\Http\Controllers\Api\V1\Students\StudentPortalController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API v1 - School Platform
|--------------------------------------------------------------------------
| Déclarer ici les routes par module.
| Enregistrer ce fichier dans bootstrap/app.php via withRouting()
| ou l'inclure depuis routes/api.php selon la version de Laravel.
*/

Route::prefix('v1')->group(function (): void {

    Route::middleware('auth:api')->group(function (): void {

        Route::prefix('/schools/{school}')
            ->middleware(['school.context', 'permission:students.view,api'])
            ->group(function (): void {
                Route::get('/students', [StudentController::class, 'index']);
                Route::get('/students/{studentId}', [StudentController::class, 'show']);
                Route::get('/students/{studentId}/history', [StudentController::class, 'history']);
                Route::get('/students/{studentId}/photo', [StudentController::class, 'downloadPhoto']);
                Route::get('/students/{studentId}/documents', [StudentController::class, 'documents']);
                Route::get('/students/{studentId}/documents/{documentId}', [StudentController::class, 'downloadDocument']);
            });

        Route::prefix('/schools/{school}')
            ->middleware(['school.context', 'permission:students.manage,api'])
            ->group(function (): void {
                Route::post('/students', [StudentAccountController::class, 'store']);
                Route::patch('/students/{studentId}', [StudentController::class, 'update']);
                Route::delete('/students/{studentId}', [StudentController::class, 'archive']);
                Route::post('/students/{studentId}/documents', [StudentController::class, 'uploadDocument']);
                Route::patch('/students/{studentId}/account-status', [StudentAccountController::class, 'setStatus']);
            });

        Route::prefix('/schools/{school}')
            ->middleware(['school.context', 'permission:students.medical.view,api'])
            ->group(function (): void {
                Route::get('/students/{studentId}/medical-information', [StudentController::class, 'medicalInformation']);
            });

        Route::prefix('/schools/{school}')
            ->middleware(['school.context', 'permission:students.medical.manage,api'])
            ->group(function (): void {
                Route::patch('/students/{studentId}/medical-information', [StudentController::class, 'updateMedicalInformation']);
            });

        Route::prefix('/schools/{school}')
            ->middleware(['school.context', 'permission:students.view,api'])
            ->group(function (): void {
                Route::get('/students/{studentId}/login-history', [StudentAccountController::class, 'loginHistory']);
            });

    });

    Route::domain('{schoolSlug}.'.config('school.tenant_base_domain'))
        ->middleware('school.subdomain')
        ->group(function (): void {
            Route::post('/student/login', [StudentSessionController::class, 'store'])->middleware('throttle:student-auth');

            Route::middleware('auth:sanctum')->prefix('/student')->group(function (): void {
                Route::put('/password', [StudentSessionController::class, 'updatePassword']);
                Route::post('/logout', [StudentSessionController::class, 'destroy']);
                Route::get('/sessions', [StudentSessionController::class, 'sessions']);
                Route::delete('/sessions/{tokenId}', [StudentSessionController::class, 'revokeSession']);
                Route::get('/login-history', [StudentSessionController::class, 'loginHistory']);

                Route::middleware('student.password.changed')->group(function (): void {
                    Route::get('/dashboard', [StudentPortalController::class, 'dashboard']);
                    Route::get('/profile', [StudentPortalController::class, 'profile']);
                    Route::get('/grades', [StudentPortalController::class, 'grades']);
                    Route::get('/bulletins', [StudentPortalController::class, 'bulletins']);
                    Route::get('/bulletins/{bulletinId}/download', [StudentPortalController::class, 'downloadBulletin']);
                    Route::get('/attendance', [StudentPortalController::class, 'attendance']);
                    Route::get('/timetable', [StudentPortalController::class, 'timetable']);
                    Route::get('/homework', [StudentPortalController::class, 'homework']);
                    Route::post('/homework/{homeworkId}/submissions', [StudentPortalController::class, 'submitHomework']);
                    Route::post('/homework/{homeworkId}/completion', [StudentPortalController::class, 'markHomeworkCompletion']);
                    Route::get('/homework/{homeworkId}/attachments/{attachmentId}/download', [StudentPortalController::class, 'downloadHomeworkAttachment']);
                    Route::get('/journal', [StudentPortalController::class, 'journal']);
                    Route::get('/documents', [StudentPortalController::class, 'documents']);
                    Route::get('/documents/{documentId}/download', [StudentPortalController::class, 'downloadDocument']);
                    Route::get('/notifications', [NotificationInboxController::class, 'index']);
                    Route::get('/notifications/unread-count', [NotificationInboxController::class, 'unreadCount']);
                    Route::patch('/notifications/read-all', [NotificationInboxController::class, 'markAllRead']);
                    Route::patch('/notifications/{notificationId}/read', [NotificationInboxController::class, 'markRead']);
                    Route::get('/notification-preferences', [NotificationPreferenceController::class, 'indexPortal']);
                    Route::put('/notification-preferences/{notificationType}', [NotificationPreferenceController::class, 'updatePortal']);
                });
            });

            Route::middleware('auth:sanctum')->prefix('/parent')->group(function (): void {
                Route::post('/logout', [StudentSessionController::class, 'destroy']);
                Route::get('/notifications', [NotificationInboxController::class, 'index']);
                Route::get('/notifications/unread-count', [NotificationInboxController::class, 'unreadCount']);
                Route::patch('/notifications/read-all', [NotificationInboxController::class, 'markAllRead']);
                Route::patch('/notifications/{notificationId}/read', [NotificationInboxController::class, 'markRead']);
                Route::get('/notification-preferences', [NotificationPreferenceController::class, 'indexPortal']);
                Route::put('/notification-preferences/{notificationType}', [NotificationPreferenceController::class, 'updatePortal']);
            });
        });
});
