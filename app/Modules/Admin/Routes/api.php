<?php

use Illuminate\Support\Facades\Route;
use App\Modules\Admin\Controllers\AdminDashboardController;
use App\Modules\Admin\Controllers\AdminLecturerController;
use App\Modules\Admin\Controllers\AdminAuthController;
use App\Modules\Course\Controllers\CourseController;
use App\Modules\Admin\Controllers\AdminManagerController; // Import this
use App\Modules\Admin\Controllers\AdminStudentController;
use App\Modules\Admin\Controllers\AdminSettingController;
use App\Modules\Admin\Models\SystemSetting;

// Public Settings Route
Route::get('/site-settings', function () {
    return response()->json(SystemSetting::current());
});

Route::prefix('admin')->group(function () {
    
    // Login
    Route::post('/login', [AdminAuthController::class, 'login']);
    
    // Protected Routes
    Route::middleware(['auth:sanctum', 'is_admin'])->group(function () {
        
        // Dashboard Stats
        Route::get('/dashboard', [AdminDashboardController::class, 'index']);

        // Lecturer Management
        Route::get('/lecturers', [AdminLecturerController::class, 'index']);
        Route::post('/lecturers', [AdminLecturerController::class, 'store']);
        Route::post('/lecturers/{id}/verify', [AdminLecturerController::class, 'verify']);
        Route::post('/lecturers/{id}/toggle', [AdminLecturerController::class, 'toggleStatus']);
        Route::put('/lecturers/{id}', [AdminLecturerController::class, 'update']);
        Route::delete('/lecturers/{id}', [AdminLecturerController::class, 'destroy']);

        // STUDENTS
        Route::get('/students', [AdminStudentController::class, 'index']);
        Route::delete('/students/{id}', [AdminStudentController::class, 'destroy']);

        // --- Admin Management ---
        Route::get('/admins', [AdminManagerController::class, 'index']); // ✅ List
        Route::post('/admins', [AdminManagerController::class, 'store']); // ✅ Create
        Route::put('/admins/{id}', [AdminManagerController::class, 'update']);
        Route::delete('/admins/{id}', [AdminManagerController::class, 'destroy']);

        Route::post('/logout', [AdminAuthController::class, 'logout']);

        // SETTINGS ROUTES
    Route::get('/settings', [AdminSettingController::class, 'index']);
    Route::post('/settings', [AdminSettingController::class, 'update']);
        
    });
    
});