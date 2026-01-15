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
        Schema::create('plant_profile', function (Blueprint $table) {
            $table->id();
            $table->string('scientific_name')->unique()->index();
            $table->string('common_name');
            $table->text('care_guide');
            $table->text('common_diseases');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('plant_profile');
    }
};
