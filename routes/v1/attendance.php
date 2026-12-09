<?php

use App\Http\Controllers\Api\V1\Attendance\AttendanceController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware('auth:api')->group(function (): void {
    Route::prefix('/schools/{school}')->middleware('school.context')->group(function (): void {
        Route::get('/attendances', [AttendanceController::class, 'index'])->middleware('permission:attendance.view,api');
        Route::get('/attendances/report', [AttendanceController::class, 'report'])->middleware('permission:reports.attendance.view,api');
        Route::get('/attendances/{attendanceId}', [AttendanceController::class, 'show'])->middleware('permission:attendance.view,api');
        Route::post('/attendances', [AttendanceController::class, 'store'])->middleware('permission:attendance.record,api');
        Route::patch('/attendances/{attendanceId}', [AttendanceController::class, 'update'])->middleware('permission:attendance.update,api');
        Route::patch('/attendances/{attendanceId}/justification', [AttendanceController::class, 'reviewJustification'])->middleware('permission:attendance.validate,api');
    });
});
