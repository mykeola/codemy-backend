<?php

use Illuminate\Support\Facades\Route;
use App\Modules\Auth\Controllers\StudentAuthController;
use App\Modules\Auth\Controllers\LecturerAuthController;

Route::prefix('auth/student')->group(function () {
    Route::post('register', [StudentAuthController::class, 'register']);
    Route::post('login', [StudentAuthController::class, 'login']);
    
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
    Route::post('login', [LecturerAuthController::class, 'login']);

    // ✅ Protected Routes (Requires Token)
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('logout', [LecturerAuthController::class, 'logout']);
    });
});
