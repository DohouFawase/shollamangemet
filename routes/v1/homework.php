<?php

use App\Http\Controllers\Api\V1\Homework\ClassJournalController;
use App\Http\Controllers\Api\V1\Homework\HomeworkController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware('auth:api')->group(function (): void {
    Route::prefix('/schools/{school}')->middleware('school.context')->group(function (): void {
        Route::get('/homework', [HomeworkController::class, 'index'])->middleware('permission:homework.view,api');
        Route::post('/homework', [HomeworkController::class, 'store'])->middleware('permission:homework.create,api');
        Route::get('/homework/{homeworkId}', [HomeworkController::class, 'show'])->middleware('permission:homework.view,api');
        Route::patch('/homework/{homeworkId}', [HomeworkController::class, 'update'])->middleware('permission:homework.update,api');
        Route::delete('/homework/{homeworkId}', [HomeworkController::class, 'destroy'])->middleware('permission:homework.delete,api');
        Route::post('/homework/{homeworkId}/attachments', [HomeworkController::class, 'uploadAttachments'])->middleware('permission:homework.update,api');
        Route::get('/homework/{homeworkId}/attachments/{attachmentId}', [HomeworkController::class, 'downloadAttachment'])->middleware('permission:homework.view,api');
        Route::delete('/homework/{homeworkId}/attachments/{attachmentId}', [HomeworkController::class, 'deleteAttachment'])->middleware('permission:homework.update,api');
        Route::get('/homework/{homeworkId}/submissions', [HomeworkController::class, 'submissions'])->middleware('permission:homework.review,api');
        Route::patch('/homework/{homeworkId}/submissions/{submissionId}', [HomeworkController::class, 'reviewSubmission'])->middleware('permission:homework.review,api');
        Route::get('/journal', [ClassJournalController::class, 'index'])->middleware('permission:homework.view,api');
        Route::post('/journal', [ClassJournalController::class, 'store'])->middleware('permission:homework.create,api');
        Route::patch('/journal/{entryId}', [ClassJournalController::class, 'update'])->middleware('permission:homework.update,api');
        Route::delete('/journal/{entryId}', [ClassJournalController::class, 'destroy'])->middleware('permission:homework.delete,api');
    });
});
