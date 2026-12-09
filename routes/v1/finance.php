<?php

use App\Http\Controllers\Api\V1\Finance\FeeController;
use App\Http\Controllers\Api\V1\Finance\PaymentController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:api')->prefix('v1/schools/{school}')->middleware('school.context')->group(function (): void {
    Route::get('/fee-categories', [FeeController::class, 'categories'])->middleware('permission:finance.fees.view,api');
    Route::post('/fee-categories', [FeeController::class, 'storeCategory'])->middleware('permission:finance.fees.manage,api');
    Route::get('/fees', [FeeController::class, 'index'])->middleware('permission:finance.fees.view,api');
    Route::post('/fees', [FeeController::class, 'store'])->middleware('permission:finance.fees.create,api');
    Route::get('/fees/{feeId}', [FeeController::class, 'show'])->middleware('permission:finance.fees.view,api');
    Route::patch('/fees/{feeId}', [FeeController::class, 'update'])->middleware('permission:finance.fees.update,api');
    Route::delete('/fees/{feeId}', [FeeController::class, 'destroy'])->middleware('permission:finance.fees.delete,api');

    Route::get('/payments', [PaymentController::class, 'index'])->middleware('permission:finance.payments.view,api');
    Route::get('/finance-report', [PaymentController::class, 'report'])->middleware('permission:finance.reports.view,api');
    Route::post('/payments', [PaymentController::class, 'store'])->middleware('permission:finance.payments.record,api');
    Route::get('/payments/{paymentId}', [PaymentController::class, 'show'])->middleware('permission:finance.payments.view,api');
    Route::post('/payments/{paymentId}/cancel', [PaymentController::class, 'cancel'])->middleware('permission:finance.payments.cancel,api');
    Route::get('/enrollments/{enrollmentId}/finance-balance', [PaymentController::class, 'balance'])->middleware('permission:finance.payments.view,api');
});
