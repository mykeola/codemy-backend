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
    // 1. Add Approval Status to Lecturers
    Schema::table('lecturers', function (Blueprint $table) {
        if (!Schema::hasColumn('lecturers', 'is_approved')) {
            $table->boolean('is_approved')->default(true); // Default to true if created by admin, false if self-registered
        }
    });

    // 2. Add Role to Admins (for Super Admin check)
    Schema::table('admins', function (Blueprint $table) {
        if (!Schema::hasColumn('admins', 'role')) {
            $table->string('role')->default('admin'); // 'super_admin' or 'admin'
        }
    });
}



    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
