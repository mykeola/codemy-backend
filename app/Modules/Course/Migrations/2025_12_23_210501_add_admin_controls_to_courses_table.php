<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->boolean('is_featured')->default(false)->after('is_published'); // For Homepage
            $table->boolean('is_premium')->default(false)->after('is_featured'); // For 4,990 Subscribers
            $table->text('deletion_reason')->nullable()->after('is_premium'); // Why it was deleted
            $table->softDeletes(); // Adds deleted_at column
        });
    }

    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->dropColumn(['is_featured', 'is_premium', 'deletion_reason']);
            $table->dropSoftDeletes();
        });
    }
};