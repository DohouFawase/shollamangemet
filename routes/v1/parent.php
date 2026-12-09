<?php

use App\Http\Controllers\Api\V1\Auth\ParentSessionController;
use App\Http\Controllers\Api\V1\Parents\ParentPortalController;
use App\Http\Controllers\Api\V1\Parents\ParentProfileController;
use App\Http\Controllers\Api\V1\Parents\ParentStudentController;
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
            ->middleware(['school.context'])
            ->group(function (): void {
                Route::get('/parents', [ParentProfileController::class, 'index'])->middleware('permission:parents.view,api');
                Route::post('/parents', [ParentProfileController::class, 'store'])->middleware('permission:parents.manage,api');
                Route::get('/parents/{parentProfile}', [ParentProfileController::class, 'show'])->middleware('permission:parents.view,api');
                Route::patch('/parents/{parentProfile}', [ParentProfileController::class, 'update'])->middleware('permission:parents.manage,api');
                Route::delete('/parents/{parentProfile}', [ParentProfileController::class, 'destroy'])->middleware('permission:parents.manage,api');

                Route::middleware('permission:parents.manage,api')->group(function (): void {
                    Route::get('/parent-students', [ParentStudentController::class, 'index']);
                    Route::post('/parent-students', [ParentStudentController::class, 'store']);
                    Route::patch('/parent-students/{linkId}', [ParentStudentController::class, 'update']);
                    Route::delete('/parent-students/{linkId}', [ParentStudentController::class, 'destroy']);
                    Route::get('/parent-students/{linkId}/permission-history', [ParentStudentController::class, 'history']);
                });
            });

    });

    Route::domain('{schoolSlug}.'.config('school.tenant_base_domain'))
        ->middleware('school.subdomain')
        ->group(function (): void {
            Route::post('/parent/login', [ParentSessionController::class, 'store'])->middleware('throttle:student-auth');

            Route::middleware('auth:sanctum')->prefix('/parent')->group(function (): void {
                Route::get('/children', [ParentPortalController::class, 'children']);
                Route::get('/children/{studentId}/{resource}', [ParentPortalController::class, 'resource']);
                Route::get('/children/{studentId}/bulletins/{bulletinId}/download', [ParentPortalController::class, 'downloadBulletin']);
                Route::get('/children/{studentId}/homework/{homeworkId}/attachments/{attachmentId}/download', [ParentPortalController::class, 'downloadHomeworkAttachment']);
                Route::get('/children/{studentId}/documents/{documentId}/download', [ParentPortalController::class, 'downloadDocument']);
            });
        });
});
