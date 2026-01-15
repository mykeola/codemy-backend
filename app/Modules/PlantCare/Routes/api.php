<?php

use App\Modules\PlantCare\Controllers\PlantAnalysisController;
use Illuminate\Support\Facades\Route;


Route::prefix('plant')->group(function () {
    Route::post('/analyze', [PlantAnalysisController::class, 'handle']);
});