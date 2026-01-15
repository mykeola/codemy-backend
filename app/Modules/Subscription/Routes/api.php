<?php

use Illuminate\Support\Facades\Route;
use App\Modules\Subscription\Controllers\SubscriptionController;

Route::prefix('subscription')->middleware(['auth:sanctum'])->group(function () {
    Route::post('/subscribe', [SubscriptionController::class, 'initiateSubscription']);
    Route::post('/verify', [SubscriptionController::class, 'verifySubscription']);
    Route::post('/courses/{id}/buy', [SubscriptionController::class, 'initiateCoursePurchase']);
    Route::post('/courses/{id}/certificate-retry', [SubscriptionController::class, 'initiateCertificateRetry']);
});