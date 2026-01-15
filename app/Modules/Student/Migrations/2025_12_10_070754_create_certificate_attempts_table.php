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
        Schema::create('certificate_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('course_id')->constrained('courses')->onDelete('cascade');
        
            $table->integer('attempt_count')->default(0);
        
            // Use this to store "extra" attempts bought (e.g., if they pay, we add +1 here)
            $table->integer('paid_attempts_balance')->default(0); 
        
            $table->timestamps();
            $table->unique(['user_id', 'course_id']); // One record per student-course pair 
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('certificate_attempts');
    }
};
