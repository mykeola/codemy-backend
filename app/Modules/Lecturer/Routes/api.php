<?php

use Illuminate\Support\Facades\Route;
use App\Modules\Lecturer\Controllers\LecturerStatsController;
use App\Modules\Lecturer\Controllers\LecturerProfileController;
use App\Modules\Lecturer\Controllers\LecturerPublicController;

Route::get('/instructors', [LecturerPublicController::class, 'index']);
Route::get('/instructors/{slug}', [LecturerPublicController::class, 'show']);

Route::prefix('lecturer')->middleware(['auth:sanctum', 'is_lecturer'])->group(function () {
    Route::get('/stats', [LecturerStatsController::class, 'index']);

    Route::get('/profile', [LecturerProfileController::class, 'index']);
    Route::post('/profile', [LecturerProfileController::class, 'update']);

});