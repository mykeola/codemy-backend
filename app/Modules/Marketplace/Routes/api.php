<?php

use Illuminate\Support\Facades\Route;
use App\Modules\Marketplace\Controllers\ProductController;
use App\Modules\Marketplace\Controllers\CheckoutController;
use App\Modules\Marketplace\Controllers\LibraryController;
use App\Modules\Marketplace\Controllers\LecturerProductController; 
use App\Modules\Course\Controllers\CourseController; 

Route::prefix('marketplace')->group(function () {

    // 1. PUBLIC ROUTES (View Shop)
    Route::get('/products', [ProductController::class, 'index']);
    Route::get('/products/{id}', [ProductController::class, 'show']);

    // 2. PROTECTED ROUTES (Buy & View Library)
    Route::middleware(['auth:sanctum'])->group(function () {
        
        
        Route::get('/lecturers-list', [CourseController::class, 'getLecturersList']);

        // Create Product Shell (Admin)
        Route::post('/products', [ProductController::class, 'store']);
        
        // Delete Product (Admin)
        Route::delete('/products/{id}', [ProductController::class, 'destroy']);

        // ✅ ADDED THIS: Admins need to be able to save edits!
        // We use match(['put', 'post']) to handle FormData file uploads gracefully
        Route::match(['put', 'post'], '/products/{id}', [ProductController::class, 'update']);
        
        // Checkout (Cart -> Paystack)
        Route::post('/checkout', [CheckoutController::class, 'checkout']);

        // My Library (View purchased books)
        Route::get('/my-library', [LibraryController::class, 'myLibrary']);

        Route::get('/generate-link/{id}', [LibraryController::class, 'getDownloadLink']);
    });

    Route::prefix('lecturer')->middleware(['auth:sanctum', 'is_lecturer'])->group(function () {
             
        // POST /api/marketplace/lecturer/products
        Route::post('/products', [LecturerProductController::class, 'store']);
             
        // GET /api/marketplace/lecturer/products (My Uploads)
        Route::get('/products', [LecturerProductController::class, 'myProducts']);

        // We use POST to handle file uploads easily
        Route::post('/products/{id}', [LecturerProductController::class, 'update']);

    });

    // 2. Public (but Signed) Route to SERVE the file
    Route::get('/secure-file/{id}', [LibraryController::class, 'serveFile'])->name('marketplace.file.serve')->middleware('signed');

    Route::post('/cart/validate', [ProductController::class, 'validateCart']);
});