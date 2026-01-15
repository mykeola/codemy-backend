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
    Schema::create('system_settings', function (Blueprint $table) {
        $table->id();
        $table->string('platform_name')->default('EduPath Learning');
        $table->boolean('maintenance_mode')->default(false);
        // You can add more global settings here later (e.g., support_email, logo_url)
        $table->timestamps();
    });

    // Insert the default row immediately so the table is never empty
    DB::table('system_settings')->insert([
        'platform_name' => 'EduPath Learning',
        'maintenance_mode' => false,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('system_settings');
    }
};
