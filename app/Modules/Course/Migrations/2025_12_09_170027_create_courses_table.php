<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique(); // friendly-url-title
            $table->text('description')->nullable();
            $table->string('thumbnail_url')->nullable(); // Path to image
        
            // Pricing & Access
            $table->decimal('price', 10, 2)->nullable(); // NULL = Free for subscribers. Set value = One-off purchase.
            $table->boolean('is_free_tier')->default(false); // If true, part of the "10 Free Courses"
        
            // Relationships
            $table->foreignId('lecturer_id')->constrained('lecturers')->onDelete('cascade'); // The "Credit"
            $table->boolean('is_published')->default(false);
        
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('courses');
    }
};
