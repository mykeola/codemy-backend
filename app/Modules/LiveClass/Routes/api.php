<?php

use Illuminate\Support\Facades\Route;
use App\Modules\LiveClass\Controllers\LiveClassController;

Route::prefix('live-classes')->group(function () {
    
    // Public (List): Logic inside handles hiding the link
    // We use 'optional' auth so we can detect users but not block guests
    Route::get('/', [LiveClassController::class, 'index']);

    // Protected (Create): Only Admins/Lecturers
    Route::middleware(['auth:sanctum', 'is_admin'])->group(function () {
        Route::post('/', [LiveClassController::class, 'store']);
        Route::delete('/{id}', [LiveClassController::class, 'destroy']);
    });
});