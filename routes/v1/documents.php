<?php

use App\Http\Controllers\Api\V1\Documents\DocumentController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/schools/{school}')->middleware(['auth:api', 'school.context'])->group(function (): void {
    Route::get('/document-categories', [DocumentController::class, 'categories'])->middleware('permission:documents.view,api');
    Route::get('/documents', [DocumentController::class, 'index'])->middleware('permission:documents.view,api');
    Route::post('/documents', [DocumentController::class, 'store'])->middleware(['permission:documents.create,api', 'permission:documents.upload,api']);
    Route::get('/documents/{documentId}', [DocumentController::class, 'show'])->middleware('permission:documents.view,api');
    Route::get('/documents/{documentId}/download', [DocumentController::class, 'download'])->middleware('permission:documents.download,api');
    Route::patch('/documents/{documentId}', [DocumentController::class, 'update'])->middleware('permission:documents.update,api');
    Route::delete('/documents/{documentId}', [DocumentController::class, 'archive'])->middleware('permission:documents.delete,api');

    Route::post('/enrollments/{enrollmentId}/documents/attestation', [DocumentController::class, 'attestation'])->middleware('permission:documents.manage,api');
    Route::post('/enrollments/{enrollmentId}/documents/attendance-certificate', [DocumentController::class, 'attendanceCertificate'])->middleware('permission:documents.manage,api');
    Route::get('/payments/{paymentId}/receipt', [DocumentController::class, 'paymentReceipt'])->middleware('permission:finance.payments.receipts.generate,api');
});
