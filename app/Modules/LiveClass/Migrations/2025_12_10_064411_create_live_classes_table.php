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
        Schema::create('live_classes', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('google_meet_url'); // The link (e.g., meet.google.com/abc-xyz)
            $table->dateTime('start_time');
        
            // Status: 'scheduled', 'live', 'ended'
            // This helps the frontend show the "LIVE NOW" badge
            $table->string('status')->default('scheduled'); 
        
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('live_classes');
    }
};
