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
        Schema::create('lecturers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
        
            // Profile fields
            $table->text('bio')->nullable();
            $table->string('profile_image_url')->nullable();
            $table->json('social_links')->nullable(); // Store { "linkedin": "...", "twitter": "..." }
            $table->boolean('is_verified')->default(false); // Admin must approve
        
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lecturers');
    }
};
