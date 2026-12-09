<?php

use App\Http\Controllers\Api\V1\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Api\V1\Auth\EmailVerificationController;
use App\Http\Controllers\Api\V1\Auth\NewPasswordController;
use App\Http\Controllers\Api\V1\Auth\ParentSessionController;
use App\Http\Controllers\Api\V1\Auth\PasswordResetLinkController;
use App\Http\Controllers\Api\V1\Auth\RegisteredUserController;
use App\Http\Controllers\Api\V1\Auth\StudentSessionController;
use App\Http\Controllers\Api\V1\Enrollments\EnrollmentController;
use App\Http\Controllers\Api\V1\Parents\ParentPortalController;
use App\Http\Controllers\Api\V1\Parents\ParentStudentController;
use App\Http\Controllers\Api\V1\Schools\SchoolAuthSettingsController;
use App\Http\Controllers\Api\V1\Schools\SchoolController;
use App\Http\Controllers\Api\V1\Schools\SchoolMembershipController;
use App\Http\Controllers\Api\V1\Students\StudentAccountController;
use App\Http\Controllers\Api\V1\Students\StudentPortalController;
use App\Http\Resources\Api\V1\Identity\UserResource;
use Illuminate\Http\Request;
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
    Route::post('/register', [RegisteredUserController::class, 'store'])->middleware('throttle:auth');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:auth');
    Route::post('/refresh', [AuthenticatedSessionController::class, 'refresh'])->middleware('throttle:auth');
    Route::post('/password/forgot', [PasswordResetLinkController::class, 'store'])->middleware('throttle:auth');
    Route::post('/password/reset', [NewPasswordController::class, 'store'])->middleware('throttle:auth');
    Route::post('/email/verify', [EmailVerificationController::class, 'verify'])->middleware('throttle:auth');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'resend'])
        ->middleware('throttle:auth');

    Route::middleware('auth:api')->group(function (): void {
        Route::post('/logout', [AuthenticatedSessionController::class, 'destroy']);
        Route::get('/me', fn (Request $request) => UserResource::make($request->user()));
        Route::get('/schools', [SchoolController::class, 'index']);
        Route::post('/schools', [SchoolController::class, 'store']);

        Route::prefix('/schools/{school}')
            ->middleware(['school.context', 'permission:memberships.manage,api'])
            ->scopeBindings()
            ->group(function (): void {
                Route::get('/memberships', [SchoolMembershipController::class, 'index']);
                Route::post('/memberships', [SchoolMembershipController::class, 'store']);
                Route::patch('/memberships/{membership}', [SchoolMembershipController::class, 'update']);
                Route::delete('/memberships/{membership}', [SchoolMembershipController::class, 'destroy']);
            });

        Route::prefix('/schools/{school}')
            ->middleware(['school.context', 'permission:students.manage,api'])
            ->group(function (): void {
                Route::post('/students', [StudentAccountController::class, 'store']);
                Route::patch('/students/{studentId}/account-status', [StudentAccountController::class, 'setStatus']);
            });

        Route::prefix('/schools/{school}')
            ->middleware(['school.context', 'permission:students.view,api'])
            ->group(function (): void {
                Route::get('/students/{studentId}/login-history', [StudentAccountController::class, 'loginHistory']);
            });

        Route::prefix('/schools/{school}')
            ->middleware(['school.context', 'permission:schools.update,api'])
            ->group(function (): void {
                Route::get('/auth-settings', [SchoolAuthSettingsController::class, 'show']);
                Route::patch('/auth-settings', [SchoolAuthSettingsController::class, 'update']);
            });

        Route::prefix('/schools/{school}')
            ->middleware(['school.context', 'permission:parents.manage,api'])
            ->group(function (): void {
                Route::get('/parent-students', [ParentStudentController::class, 'index']);
                Route::post('/parent-students', [ParentStudentController::class, 'store']);
                Route::patch('/parent-students/{linkId}', [ParentStudentController::class, 'update']);
                Route::delete('/parent-students/{linkId}', [ParentStudentController::class, 'destroy']);
                Route::get('/parent-students/{linkId}/permission-history', [ParentStudentController::class, 'history']);
            });

        Route::prefix('/schools/{school}')
            ->middleware(['school.context', 'permission:enrollments.manage,api'])
            ->group(function (): void {
                Route::post('/enrollments', [EnrollmentController::class, 'store']);
                Route::patch('/enrollments/{enrollmentId}', [EnrollmentController::class, 'update']);
            });
    });

    Route::domain('{schoolSlug}.'.config('school.tenant_base_domain'))
        ->middleware('school.subdomain')
        ->group(function (): void {
            Route::post('/student/login', [StudentSessionController::class, 'store'])->middleware('throttle:student-auth');
            Route::post('/parent/login', [ParentSessionController::class, 'store'])->middleware('throttle:student-auth');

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
                    Route::get('/documents', [StudentPortalController::class, 'documents']);
                    Route::get('/documents/{documentId}/download', [StudentPortalController::class, 'downloadDocument']);
                    Route::get('/notifications', [StudentPortalController::class, 'notifications']);
                });
            });

            Route::middleware('auth:sanctum')->prefix('/parent')->group(function (): void {
                Route::post('/logout', [StudentSessionController::class, 'destroy']);
                Route::get('/children', [ParentPortalController::class, 'children']);
                Route::get('/children/{studentId}/{resource}', [ParentPortalController::class, 'resource']);
                Route::get('/children/{studentId}/bulletins/{bulletinId}/download', [ParentPortalController::class, 'downloadBulletin']);
                Route::get('/children/{studentId}/documents/{documentId}/download', [ParentPortalController::class, 'downloadDocument']);
            });
        });
});
