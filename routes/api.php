<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Modules\Payment\Controllers\PaymentController; // Global Controller
// use App\Modules\Auth\Controllers\LecturerAuthController; // Import the controller
use App\Http\Controllers\Api\ContactController;

/*
|--------------------------------------------------------------------------
| Main API Routes
|--------------------------------------------------------------------------
*/
// Route::post('/auth/lecturer/login', [LecturerAuthController::class, 'login']);

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');


Route::post('/contact', [ContactController::class, 'store']);

// ... existing routes ...

// Load Admin Module Routes
// require base_path('app/Modules/Admin/Routes/api.php');