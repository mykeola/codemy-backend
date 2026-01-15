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
    Schema::table('lecturers', function (Blueprint $table) {
        
        // 1. Check if 'publications' column exists before adding
        if (!Schema::hasColumn('lecturers', 'publications')) {
            $table->json('publications')->nullable();
        }

        // 2. Check for 'certifications'
        if (!Schema::hasColumn('lecturers', 'certifications')) {
            $table->json('certifications')->nullable();
        }

        // 3. Check for 'social_links'
        if (!Schema::hasColumn('lecturers', 'social_links')) {
            $table->json('social_links')->nullable();
        }

        // 4. Handle 'phone' (Ensure it exists first or modify it)
        if (Schema::hasColumn('lecturers', 'phone')) {
            $table->string('phone')->nullable()->change();
        } else {
            $table->string('phone')->nullable();
        }
    });
}

public function down()
{
    Schema::table('lecturers', function (Blueprint $table) {
        $table->dropColumn(['publications', 'certifications', 'social_links']);
    });
}
};
