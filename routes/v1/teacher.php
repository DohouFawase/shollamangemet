<?php

use App\Http\Controllers\Api\V1\Teachers\TeacherProfileController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')
    ->middleware('auth:api')
    ->group(function (): void {
        Route::prefix('/schools/{school}')
            ->middleware('school.context')
            ->scopeBindings()
            ->group(function (): void {
                Route::get('/teachers', [TeacherProfileController::class, 'index'])->middleware('permission:teachers.view,api');
                Route::post('/teachers', [TeacherProfileController::class, 'store'])->middleware('permission:teachers.manage,api');
                Route::get('/teachers/{teacherProfile}', [TeacherProfileController::class, 'show'])->middleware('permission:teachers.view,api');
                Route::patch('/teachers/{teacherProfile}', [TeacherProfileController::class, 'update'])->middleware('permission:teachers.manage,api');
                Route::delete('/teachers/{teacherProfile}', [TeacherProfileController::class, 'destroy'])->middleware('permission:teachers.manage,api');
                Route::get('/teachers/{teacherProfile}/assignments', [TeacherProfileController::class, 'assignments'])->middleware('permission:teaching.assignments.view,api');
                Route::get('/teachers/{teacherProfile}/assignment-history', [TeacherProfileController::class, 'assignmentHistory'])->middleware('permission:teaching.assignments.view,api');
                Route::get('/teachers/{teacherProfile}/timetable', [TeacherProfileController::class, 'timetable'])->middleware('permission:timetables.view,api');
                Route::get('/teachers/{teacherProfile}/availabilities', [TeacherProfileController::class, 'availabilities'])->middleware('permission:teachers.view,api');
                Route::post('/teachers/{teacherProfile}/availabilities', [TeacherProfileController::class, 'storeAvailability'])->middleware('permission:teachers.manage,api');
                Route::delete('/teachers/{teacherProfile}/availabilities/{teacherAvailability}', [TeacherProfileController::class, 'destroyAvailability'])->middleware('permission:teachers.manage,api');
            });
    });
