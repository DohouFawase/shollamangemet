<?php

use App\Http\Controllers\Api\V1\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Api\V1\Auth\EmailVerificationController;
use App\Http\Controllers\Api\V1\Auth\NewPasswordController;
use App\Http\Controllers\Api\V1\Auth\PasswordResetLinkController;
use App\Http\Controllers\Api\V1\Auth\RegisteredUserController;
use App\Http\Controllers\Api\V1\Schools\SchoolController;
use App\Http\Resources\Api\V1\Identity\UserResource;
use Illuminate\Http\Request;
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
    Route::post('/register', [RegisteredUserController::class, 'store'])->middleware('throttle:auth');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:auth');
    Route::post('/refresh', [AuthenticatedSessionController::class, 'refresh'])->middleware('throttle:auth');
    Route::post('/password/forgot', [PasswordResetLinkController::class, 'store'])->middleware('throttle:auth');
    Route::post('/password/reset', [NewPasswordController::class, 'store'])->middleware('throttle:auth');
    Route::post('/email/verify', [EmailVerificationController::class, 'verify'])->middleware('throttle:auth');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'resend'])
        ->middleware('throttle:auth');

    Route::middleware('auth:api')->group(function (): void {
        Route::post('/logout', [AuthenticatedSessionController::class, 'destroy']);
        Route::get('/me', fn (Request $request) => UserResource::make($request->user()));

    });

});
