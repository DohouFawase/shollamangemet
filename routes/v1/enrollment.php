<?php

use App\Http\Controllers\Api\V1\Enrollments\EnrollmentController;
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
                Route::get('/enrollments', [EnrollmentController::class, 'index'])->middleware('permission:enrollments.view,api');
                Route::get('/enrollments/{enrollmentId}', [EnrollmentController::class, 'show'])->middleware('permission:enrollments.view,api');
                Route::post('/enrollments', [EnrollmentController::class, 'store'])->middleware('permission:enrollments.manage,api');
                Route::patch('/enrollments/{enrollmentId}', [EnrollmentController::class, 'update'])->middleware('permission:enrollments.manage,api');
                Route::post('/enrollments/{enrollmentId}/validate', [EnrollmentController::class, 'validateApplication'])->middleware('permission:enrollments.validate,api');
                Route::post('/enrollments/{enrollmentId}/reject', [EnrollmentController::class, 'reject'])->middleware('permission:enrollments.reject,api');
                Route::post('/enrollments/{enrollmentId}/depart', [EnrollmentController::class, 'depart'])->middleware('permission:enrollments.manage,api');
                Route::post('/enrollments/{enrollmentId}/transfer', [EnrollmentController::class, 'transfer'])->middleware('permission:enrollments.transfer,api');
                Route::get('/enrollments/{enrollmentId}/documents', [EnrollmentController::class, 'documentReviews'])->middleware('permission:enrollments.view,api');
                Route::put('/enrollments/{enrollmentId}/documents', [EnrollmentController::class, 'reviewDocument'])->middleware('permission:enrollments.validate,api');
            });
    });

});
