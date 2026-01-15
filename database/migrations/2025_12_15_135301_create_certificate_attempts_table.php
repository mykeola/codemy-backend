<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        // We check if it exists first to avoid crashing your real DB if you migrate later
        if (!Schema::hasTable('certificate_attempts')) {
            Schema::create('certificate_attempts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->onDelete('cascade');
                $table->foreignId('course_id')->constrained()->onDelete('cascade');
                
                // Tracks how many times they failed (Max 3 free)
                $table->integer('attempt_count')->default(0); 
                
                // Tracks how many extra paid tries they bought
                $table->integer('paid_attempts_balance')->default(0); 
                
                $table->timestamps();

                // Prevent duplicates
                $table->unique(['user_id', 'course_id']);
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('certificate_attempts');
    }
};