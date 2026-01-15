<?php

use Illuminate\Support\Facades\Route;
use App\Modules\Payment\Controllers\PaymentController;

Route::prefix('payment')->group(function () {
    Route::get('/callback', [PaymentController::class, 'handleCallback'])->name('paystack.callback');
    Route::post('/webhook', [PaymentController::class, 'handleWebhook'])->name('paystack.webhook');
});

Route::middleware('auth:sanctum')->group(function () {
    // Payment Module Route
    Route::post('/student/courses/{course}/certificate-retry', [App\Modules\Payment\Controllers\PaymentController::class, 'initializeRetryPayment']);
});