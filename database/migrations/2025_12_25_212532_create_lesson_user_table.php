<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
{
    Schema::create('lesson_user', function (Blueprint $table) {
        $table->id();
        $table->foreignId('user_id')->constrained()->onDelete('cascade');
        // Assuming your lessons table is named 'lessons'
        $table->foreignId('lesson_id')->constrained()->onDelete('cascade'); 
        $table->boolean('completed')->default(true);
        $table->timestamps(); // crucial for tracking WHEN they learned
    });
}

public function down()
{
    Schema::dropIfExists('lesson_user');}
    
};
