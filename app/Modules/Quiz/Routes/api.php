<?php

use Illuminate\Support\Facades\Route;
use App\Modules\Quiz\Controllers\LecturerQuizController;
use App\Modules\Quiz\Controllers\StudentQuizController;

Route::prefix('quiz')->middleware(['auth:sanctum'])->group(function () {
    
    // Lecturer: Create Assignment
    // Note: Assuming you have a middleware to check 'is_lecturer' or 'admin'
    // For now, we allow any auth user for testing
    Route::post('/create', [LecturerQuizController::class, 'storeAssignment']);
    Route::post('/{id}/questions', [LecturerQuizController::class, 'storeQuestions']);

    // Student: Take Quiz
    Route::get('/{id}/start', [StudentQuizController::class, 'start']);
    Route::post('/{id}/submit', [StudentQuizController::class, 'submit']);

    // View & Manage
    Route::get('/lecturer/all', [LecturerQuizController::class, 'myQuizzes']); // List my quizzes
    Route::get('/lecturer/{id}/results', [LecturerQuizController::class, 'quizResults']); // See student scores

});