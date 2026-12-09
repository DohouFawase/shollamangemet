<?php

use App\Http\Controllers\Api\V1\Academics\AcademicDecisionController;
use App\Http\Controllers\Api\V1\Academics\AcademicExamController;
use App\Http\Controllers\Api\V1\Academics\AcademicPeriodController;
use App\Http\Controllers\Api\V1\Academics\AcademicRulesController;
use App\Http\Controllers\Api\V1\Academics\SchoolAcademicYearController;
use App\Http\Controllers\Api\V1\Schools\SchoolAuthSettingsController;
use App\Http\Controllers\Api\V1\Schools\SchoolController;
use App\Http\Controllers\Api\V1\Schools\SchoolLevelController;
use App\Http\Controllers\Api\V1\Schools\SchoolMembershipController;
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

    Route::middleware('auth:api')->group(function (): void {
        Route::get('/schools', [SchoolController::class, 'index']);
        Route::post('/schools', [SchoolController::class, 'store']);

        Route::prefix('/schools/{school}')
            ->middleware(['school.context'])
            ->scopeBindings()
            ->group(function (): void {
                Route::get('/', [SchoolController::class, 'show'])->middleware('permission:schools.view,api');
                Route::get('/dashboard', [SchoolController::class, 'dashboard'])->middleware('permission:schools.view,api');
                Route::patch('/', [SchoolController::class, 'update'])->middleware('permission:schools.update,api');
                Route::patch('/status', [SchoolController::class, 'setStatus'])->middleware('permission:schools.update,api');
                Route::delete('/', [SchoolController::class, 'archive'])->middleware('permission:schools.delete,api');
                Route::get('/levels', [SchoolLevelController::class, 'index'])->middleware('permission:schools.view,api');
                Route::post('/levels', [SchoolLevelController::class, 'store'])->middleware('permission:schools.update,api');
                Route::patch('/levels/{levelId}', [SchoolLevelController::class, 'update'])->middleware('permission:schools.update,api');
                Route::delete('/levels/{levelId}', [SchoolLevelController::class, 'destroy'])->middleware('permission:schools.update,api');
                Route::get('/academic-years', [SchoolAcademicYearController::class, 'index'])->middleware('permission:academics.years.view,api');
                Route::post('/academic-years', [SchoolAcademicYearController::class, 'store'])->middleware('permission:academics.years.create,api');
                Route::get('/academic-years/{id}', [SchoolAcademicYearController::class, 'show'])->middleware('permission:academics.years.view,api');
                Route::patch('/academic-years/{id}', [SchoolAcademicYearController::class, 'update'])->middleware('permission:academics.years.update,api');
                Route::patch('/academic-years/{id}/status', [SchoolAcademicYearController::class, 'setStatus'])->middleware('permission:academics.years.update,api');
                Route::delete('/academic-years/{id}', [SchoolAcademicYearController::class, 'destroy'])->middleware('permission:academics.years.close,api');
            });

        Route::prefix('/schools/{school}/academic-years/{academicYearId}')
            ->middleware(['school.context'])
            ->group(function (): void {
                Route::get('/periods', [AcademicPeriodController::class, 'index'])->middleware('permission:academics.periods.view,api');
                Route::post('/periods', [AcademicPeriodController::class, 'store'])->middleware('permission:academics.periods.create,api');
                Route::patch('/periods/{periodId}', [AcademicPeriodController::class, 'update'])->middleware('permission:academics.periods.update,api');
                Route::delete('/periods/{periodId}', [AcademicPeriodController::class, 'destroy'])->middleware('permission:academics.periods.delete,api');
                Route::get('/rules', [AcademicRulesController::class, 'show'])->middleware('permission:academics.years.view,api');
                Route::patch('/rules', [AcademicRulesController::class, 'update'])->middleware('permission:academics.years.update,api');
                Route::get('/exams', [AcademicExamController::class, 'index'])->middleware('permission:grades.evaluations.view,api');
                Route::post('/exams', [AcademicExamController::class, 'store'])->middleware('permission:grades.evaluations.create,api');
                Route::patch('/exams/{examId}', [AcademicExamController::class, 'update'])->middleware('permission:grades.evaluations.update,api');
                Route::delete('/exams/{examId}', [AcademicExamController::class, 'destroy'])->middleware('permission:grades.evaluations.delete,api');
                Route::get('/decisions', [AcademicDecisionController::class, 'index'])->middleware('permission:academics.decisions.view,api');
                Route::post('/decisions', [AcademicDecisionController::class, 'store'])->middleware('permission:academics.decisions.manage,api');
                Route::patch('/decisions/{decisionId}', [AcademicDecisionController::class, 'update'])->middleware('permission:academics.decisions.manage,api');
            });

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
            ->middleware(['school.context', 'permission:schools.update,api'])
            ->group(function (): void {
                Route::get('/auth-settings', [SchoolAuthSettingsController::class, 'show']);
                Route::patch('/auth-settings', [SchoolAuthSettingsController::class, 'update']);
            });

        Route::middleware('auth:api')->group(function (): void {
            Route::get('/me', fn (Request $request) => UserResource::make($request->user()));
            Route::get('/schools', [SchoolController::class, 'index']);
            Route::post('/schools', [SchoolController::class, 'store']);

        });
    });

});
