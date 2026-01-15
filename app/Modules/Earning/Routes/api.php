<?php

use Illuminate\Support\Facades\Route;
use App\Modules\Earning\Controllers\LecturerEarningController;

Route::prefix('lecturer')->middleware(['auth:sanctum', 'is_lecturer'])->group(function () {
    Route::get('/earnings', [LecturerEarningController::class, 'index']);
});