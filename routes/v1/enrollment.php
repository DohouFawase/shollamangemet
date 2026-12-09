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
            ->middleware(['school.context', 'permission:enrollments.manage,api'])
            ->group(function (): void {
                Route::post('/enrollments', [EnrollmentController::class, 'store']);
                Route::patch('/enrollments/{enrollmentId}', [EnrollmentController::class, 'update']);
            });
    });

});
