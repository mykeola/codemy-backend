<?php

use Illuminate\Support\Facades\Route;
use App\Modules\Community\Controllers\ForumController;

Route::middleware('auth:sanctum')->prefix('community/courses/{course}')->group(function () {
    Route::get('messages', [ForumController::class, 'index']);
    Route::post('messages', [ForumController::class, 'store']);
});
