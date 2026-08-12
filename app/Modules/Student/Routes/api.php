<?php

use Illuminate\Support\Facades\Route;
use App\Modules\Student\Controllers\ProgressController;
use App\Modules\Student\Controllers\CertificateController;
// ADD THIS IMPORT:
use App\Modules\Student\Controllers\StudentCourseController;
use App\Modules\Student\Controllers\StudentController;

Route::prefix('student')->middleware(['auth:sanctum'])->group(function () {
    
    // --- DASHBOARD ROUTES (New) ---
    // 1. List my enrolled/purchased courses
    Route::get('/courses', [StudentCourseController::class, 'index']);
    
    // 2. Enroll in a course (for Free Tier or Subscribers)
    Route::post('/courses/{id}/enroll', [StudentCourseController::class, 'enroll']);

    // 3. List courses available for enrollment (Pool/Free)
    Route::get('/eligible-courses', [StudentCourseController::class, 'eligibleCourses']);


    // --- PROGRESS ROUTES (Existing) ---
    // Mark lesson as done
    Route::post('/lessons/{id}/complete', [ProgressController::class, 'markAsComplete']);
    
    // Get progress for a course
    Route::get('/courses/{id}/progress', [ProgressController::class, 'getCourseProgress']);

    // --- CERTIFICATE ROUTES (Existing) ---
    Route::get('/courses/{id}/certificate', [CertificateController::class, 'download']);

    // Add the new stat route
    Route::get('dashboard/stats', [StudentController::class, 'getDashboardStats']);

    Route::post('/student/courses/{course}/certificate-retry', [App\Modules\Payment\Controllers\PaymentController::class, 'initializeRetryPayment']);
    Route::get('/courses', [StudentController::class, 'getEnrolledCourses']);
    Route::get('/activity', [StudentController::class, 'getLearningActivity']);

    Route::post('/profile-update', [StudentController::class, 'updateProfile']);

    

});