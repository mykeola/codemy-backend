<?php

use Illuminate\Support\Facades\Route;
use App\Modules\Course\Controllers\CourseController;
use App\Modules\Course\Controllers\LessonController;

Route::prefix('courses')->group(function () {
    Route::get('/featured', [CourseController::class, 'featured']);
    // --- 📹 STREAM ROUTE (Signed URLs) ---
    // Moved OUT of auth:sanctum group so the browser iframe can load it with just the signature
    Route::get('/lessons/{lesson}/stream', [LessonController::class, 'streamVideo'])
        ->name('courses.lessons.stream')
        ->middleware('signed');

    Route::get('/lecturers-list', [CourseController::class, 'getLecturersList']);
    
    // --- 🔓 BUY ROUTES ---
    Route::middleware(['auth:sanctum'])->group(function () {
        // Route::get('/lessons/{lesson}/stream', [LessonController::class, 'streamVideo']); // MOVED UP
        Route::post('/{id}/buy', [CourseController::class, 'buy'])->name('courses.buy');
        Route::delete('/{id}', [CourseController::class, 'destroy']);
        Route::post('/', [CourseController::class, 'store']); 
        Route::put('/{id}', [CourseController::class, 'update']); 
    });
    
    // -------------------------------------------------------------------
    // 1. SPECIFIC ROUTES FIRST (Lecturer & Dashboard)
    // -------------------------------------------------------------------
    // We place this AT THE TOP so '/mine' doesn't get confused with '/{id}'
    Route::middleware(['auth:sanctum', 'is_lecturer'])->group(function () {
        
        // ✅ This must be matched BEFORE /{id}
        Route::get('/mine', [CourseController::class, 'myCourses']); 

        // ✅ ADD THIS LINE: This allows you to view your own specific course (even drafts)
        Route::get('/{id}', [CourseController::class, 'myCourseDetails']);

        Route::post('/{id}/lessons', [LessonController::class, 'store']); 
        
        
        // Existing routes...
        Route::get('/{course}/lessons/{lesson}', [LessonController::class, 'show']);
        Route::put('/{id}/lessons/{lessonId}', [LessonController::class, 'update']); 
        // Note: Use POST for updates with files in Laravel, or use PUT with the "_method" => "PUT" field in the form data.

        // ✅ NEW: Add this line to allow deleting lessons
        Route::delete('/{id}/lessons/{lessonId}', [LessonController::class, 'destroy']);
        // Ensure this route exists to support your handleDeleteMaterial function
        Route::delete('/{course}/lessons/{lesson}/materials/{material}', [LessonController::class, 'deleteMaterial']);

    });

    // -------------------------------------------------------------------
    // 2. PUBLIC ROUTES
    // -------------------------------------------------------------------
    
    Route::get('/', [CourseController::class, 'index']);

    // -------------------------------------------------------------------
    // 3. WILDCARD ROUTES LAST
    // -------------------------------------------------------------------
    // This catches everything else. If you put this at the top, it breaks everything below.
    Route::get('/{id}', [CourseController::class, 'show'])->name('courses.show'); 


    Route::middleware(['auth:sanctum'])->post('/courses/{id}/reviews', [CourseController::class, 'storeReview']);

    
});

// api.php
Route::get('/student/materials/{material}/download', [LessonController::class, 'downloadMaterial'])
    ->middleware('auth:sanctum');