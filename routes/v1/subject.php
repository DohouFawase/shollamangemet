<?php

use App\Http\Controllers\Api\V1\Subjects\ClassSubjectController;
use App\Http\Controllers\Api\V1\Subjects\SubjectController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')
    ->middleware('auth:api')
    ->group(function (): void {
        Route::prefix('/schools/{school}')
            ->middleware('school.context')
            ->scopeBindings()
            ->group(function (): void {
                Route::get('/subjects', [SubjectController::class, 'index'])->middleware('permission:subjects.view,api');
                Route::post('/subjects', [SubjectController::class, 'store'])->middleware('permission:subjects.manage,api');
                Route::get('/subjects/{subject}', [SubjectController::class, 'show'])->middleware('permission:subjects.view,api');
                Route::patch('/subjects/{subject}', [SubjectController::class, 'update'])->middleware('permission:subjects.manage,api');
                Route::delete('/subjects/{subject}', [SubjectController::class, 'destroy'])->middleware('permission:subjects.manage,api');
                Route::get('/subjects/{subject}/levels', [SubjectController::class, 'levels'])->middleware('permission:subjects.view,api');
                Route::put('/subjects/{subject}/levels', [SubjectController::class, 'syncLevels'])->middleware('permission:subjects.manage,api');
                Route::get('/classes/{schoolClass}/subjects', [ClassSubjectController::class, 'index'])->middleware('permission:subjects.view,api');
                Route::post('/classes/{schoolClass}/subjects', [ClassSubjectController::class, 'store'])->middleware('permission:subjects.manage,api');
                Route::patch('/classes/{schoolClass}/subjects/{classSubject}', [ClassSubjectController::class, 'update'])->middleware('permission:subjects.manage,api');
                Route::delete('/classes/{schoolClass}/subjects/{classSubject}', [ClassSubjectController::class, 'destroy'])->middleware('permission:subjects.manage,api');
            });
    });
