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
        Schema::create('lessons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('courses')->onDelete('cascade');
        
            $table->string('title');
            $table->string('video_url')->nullable(); // Can be local path or YouTube/Vimeo ID
            $table->integer('duration_minutes')->default(0);
            $table->integer('position')->default(0); // To order lessons (1, 2, 3...)
            $table->boolean('is_preview')->default(false); // Allow non-subs to watch this specific lesson?
        
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lessons');
    }
};
