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
        Schema::create('course_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('course_id')->constrained('courses')->onDelete('cascade');
        
            // This is important: How did they get access?
            // 'purchased' = They bought it forever.
            // 'gift' = Admin gave it to them.
            $table->string('access_type')->default('purchased'); 
        
            $table->decimal('price_paid', 10, 2)->nullable(); // Good for records
            $table->timestamp('purchased_at')->useCurrent();

            $table->string('reference')->nullable();
            
            $table->timestamps();
            // Prevent buying the same course twice
            $table->unique(['user_id', 'course_id']);        
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('course_user');
    }
};
