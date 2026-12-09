<?php

use App\Http\Controllers\Api\V1\Reports\SchoolReportController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/schools/{school}')->middleware(['auth:api', 'school.context'])->group(function (): void {
    Route::get('/reports/administrative', [SchoolReportController::class, 'administrative'])->middleware('permission:reports.students.view,api');
    Route::get('/reports/academic', [SchoolReportController::class, 'academic'])->middleware('permission:reports.academic.view,api');
    Route::get('/reports/financial', [SchoolReportController::class, 'financial'])->middleware('permission:reports.finance.view,api');
    Route::get('/reports/attendance', [SchoolReportController::class, 'attendance'])->middleware('permission:reports.attendance.view,api');
    Route::get('/reports/attendance/students/{studentId}', [SchoolReportController::class, 'studentAttendance'])->middleware('permission:reports.attendance.view,api');
    Route::get('/reports/{type}/export', [SchoolReportController::class, 'export'])->middleware('permission:reports.export,api');
});
