<?php

use App\Http\Controllers\Api\V1\University\UniversityApiController;
use App\Http\Middleware\RequireUniversitySchoolType;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware('auth:api')->group(function (): void {
    Route::prefix('/schools/{school}/university')->middleware(['school.context', RequireUniversitySchoolType::class])->group(function (): void {
        Route::get('/{resource}', [UniversityApiController::class, 'index'])->where('resource', '[a-z-]+');
        Route::post('/{resource}', [UniversityApiController::class, 'store'])->where('resource', '[a-z-]+');
        Route::get('/{resource}/{recordId}', [UniversityApiController::class, 'show'])->where('resource', '[a-z-]+');
        Route::patch('/{resource}/{recordId}', [UniversityApiController::class, 'update'])->where('resource', '[a-z-]+');
        Route::delete('/{resource}/{recordId}', [UniversityApiController::class, 'archive'])->where('resource', '[a-z-]+');
        Route::post('/academic-results/{recordId}/validate', [UniversityApiController::class, 'validateResult'])->middleware('permission:university.results.validate,api');
        Route::post('/academic-rule-sets/{recordId}/approve', [UniversityApiController::class, 'approveRuleSet'])->middleware('permission:university.jury.manage,api');
    });
});
