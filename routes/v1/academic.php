<?php

use App\Http\Controllers\Api\V1\Academics\AcademicDecisionController;
use App\Http\Controllers\Api\V1\Academics\AcademicExamController;
use App\Http\Controllers\Api\V1\Academics\AcademicPeriodController;
use App\Http\Controllers\Api\V1\Academics\AcademicRulesController;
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

       
    });

});
