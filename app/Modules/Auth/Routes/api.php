<?php

use Illuminate\Support\Facades\Route;
use App\Modules\Auth\Controllers\StudentAuthController;
use App\Modules\Auth\Controllers\LecturerAuthController;
use App\Modules\Auth\Controllers\ForgotPasswordController;

Route::prefix('auth')->group(function () {
    Route::post('/forgot-password', [ForgotPasswordController::class, 'sendResetLink'])->middleware('throttle:3,1');
    Route::post('/reset-password', [ForgotPasswordController::class, 'resetPassword']);
});

Route::prefix('auth/student')->group(function () {
    Route::post('register', [StudentAuthController::class, 'register']);
    Route::post('login', [StudentAuthController::class, 'login']);
    
    Route::post('google-login', [App\Modules\Auth\Controllers\GoogleAuthController::class, 'login']);
    
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('logout', [StudentAuthController::class, 'logout']);
        Route::get('me', [StudentAuthController::class, 'me']);
    });
});

Route::middleware('auth:sanctum')->group(function () {
    Route::put('/user/password', [StudentAuthController::class, 'updatePassword']);
});
    
// ... student routes ...

Route::prefix('auth/lecturer')->group(function () {
    Route::post('register', [LecturerAuthController::class, 'register']);
    Route::post('login', [LecturerAuthController::class, 'login']);

    // ✅ Protected Routes (Requires Token)
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('logout', [LecturerAuthController::class, 'logout']);
    });
});
