<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. PRODUCTS (Ebooks, Digital Downloads)
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2);
            $table->string('file_url'); // Path to the secure PDF/Zip
            $table->string('thumbnail_url')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 2. ORDERS (Represents the Cart being checked out)
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('reference')->unique(); // Link to Paystack
            $table->decimal('total_amount', 10, 2);
            $table->string('status')->default('pending'); // pending, paid, failed
            $table->timestamps();
        });

        // 3. ORDER ITEMS (The actual items in that order)
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->onDelete('cascade');
            $table->foreignId('product_id')->constrained('products');
            $table->decimal('price', 10, 2); // Price at moment of purchase
            $table->timestamps();
        });

        // 4. PURCHASED PRODUCTS (The "Library" for the student)
        Schema::create('product_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('product_id')->constrained('products')->onDelete('cascade');
            $table->timestamp('purchased_at')->useCurrent();
            $table->unique(['user_id', 'product_id']); // Prevent duplicate ownership
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_user');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('products');
    }
};