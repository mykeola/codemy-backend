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
        Schema::table('forum_messages', function (Blueprint $table) {
            $table->string('sender_type')->default('student')->after('user_id'); // 'student' or 'lecturer'
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('forum_messages', function (Blueprint $table) {
            //
        });
    }
};
