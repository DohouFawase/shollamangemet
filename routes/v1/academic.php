<?php

use App\Http\Controllers\Api\V1\Academics\AcademicDecisionController;
use App\Http\Controllers\Api\V1\Academics\AcademicExamController;
use App\Http\Controllers\Api\V1\Academics\AcademicPeriodController;
use App\Http\Controllers\Api\V1\Academics\AcademicRulesController;
use App\Http\Controllers\Api\V1\Grades\BulletinController;
use App\Http\Controllers\Api\V1\Grades\GradeController;
use App\Http\Controllers\Api\V1\Grades\SchoolGradeSettingsController;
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

        Route::prefix('/schools/{school}')->middleware('school.context')->group(function (): void {
            Route::get('/grade-settings', [SchoolGradeSettingsController::class, 'show'])->middleware('permission:grades.settings.view,api');
            Route::patch('/grade-settings', [SchoolGradeSettingsController::class, 'update'])->middleware('permission:grades.settings.manage,api');
            Route::get('/academic-years/{academicYearId}/grade-summary', [GradeController::class, 'classSummary'])->middleware('permission:grades.view,api');
            Route::get('/academic-years/{academicYearId}/bulletins', [BulletinController::class, 'index'])->middleware('permission:bulletins.view,api');
            Route::post('/academic-years/{academicYearId}/bulletins/generate', [BulletinController::class, 'generate'])->middleware('permission:bulletins.generate,api');
            Route::post('/academic-years/{academicYearId}/bulletins/{bulletinId}/validate', [BulletinController::class, 'validateBulletin'])->middleware('permission:bulletins.validate,api');
            Route::post('/academic-years/{academicYearId}/bulletins/{bulletinId}/publish', [BulletinController::class, 'publish'])->middleware('permission:bulletins.publish,api');
            Route::get('/academic-years/{academicYearId}/bulletins/{bulletinId}/download', [BulletinController::class, 'download'])->middleware('permission:bulletins.download,api');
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
                Route::get('/exams/{examId}/grades', [GradeController::class, 'index'])->middleware('permission:grades.view,api');
                Route::post('/exams/{examId}/grades', [GradeController::class, 'store'])->middleware('permission:grades.record,api');
                Route::post('/exams/{examId}/grades/validate', [GradeController::class, 'validateBatch'])->middleware('permission:grades.validate,api');
                Route::patch('/exams/{examId}/grades/{gradeId}', [GradeController::class, 'update'])->middleware('permission:grades.update,api');
                Route::delete('/exams/{examId}/grades/{gradeId}', [GradeController::class, 'destroy'])->middleware('permission:grades.delete,api');
                Route::get('/exams/{examId}/grades/{gradeId}/history', [GradeController::class, 'history'])->middleware('permission:grades.view,api');
                Route::get('/decisions', [AcademicDecisionController::class, 'index'])->middleware('permission:academics.decisions.view,api');
                Route::post('/decisions', [AcademicDecisionController::class, 'store'])->middleware('permission:academics.decisions.manage,api');
                Route::patch('/decisions/{decisionId}', [AcademicDecisionController::class, 'update'])->middleware('permission:academics.decisions.manage,api');
            });

       
    });

});
