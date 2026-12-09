<?php

use App\Http\Controllers\Api\V1\Classes\ClassAssignmentController;
use App\Http\Controllers\Api\V1\Classes\SchoolClassController;
use App\Http\Controllers\Api\V1\Classes\SchoolRoomController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')
    ->middleware('auth:api')
    ->group(function (): void {
        Route::prefix('/schools/{school}')
            ->middleware('school.context')
            ->scopeBindings()
            ->group(function (): void {
                Route::get('/classes', [SchoolClassController::class, 'index'])->middleware('permission:classes.view,api');
                Route::post('/classes', [SchoolClassController::class, 'store'])->middleware('permission:classes.manage,api');
                Route::get('/classes/{schoolClass}', [SchoolClassController::class, 'show'])->middleware('permission:classes.view,api');
                Route::patch('/classes/{schoolClass}', [SchoolClassController::class, 'update'])->middleware('permission:classes.manage,api');
                Route::delete('/classes/{schoolClass}', [SchoolClassController::class, 'destroy'])->middleware('permission:classes.manage,api');
                Route::get('/classes/{schoolClass}/students', [SchoolClassController::class, 'students'])->middleware('permission:classes.view,api');
                Route::post('/classes/{schoolClass}/students', [ClassAssignmentController::class, 'store'])->middleware(['permission:classes.manage,api', 'permission:enrollments.manage,api']);
                Route::get('/enrollments/{enrollment}/class-history', [ClassAssignmentController::class, 'history'])->middleware('permission:classes.view,api');

                Route::get('/rooms', [SchoolRoomController::class, 'index'])->middleware('permission:classes.view,api');
                Route::post('/rooms', [SchoolRoomController::class, 'store'])->middleware('permission:classes.manage,api');
                Route::patch('/rooms/{schoolRoom}', [SchoolRoomController::class, 'update'])->middleware('permission:classes.manage,api');
                Route::delete('/rooms/{schoolRoom}', [SchoolRoomController::class, 'destroy'])->middleware('permission:classes.manage,api');
            });
    });
