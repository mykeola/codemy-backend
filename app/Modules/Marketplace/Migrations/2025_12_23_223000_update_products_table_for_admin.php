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
    Schema::table('products', function (Blueprint $table) {
        // 1. Ownership & ID
        if (!Schema::hasColumn('products', 'lecturer_id')) {
            $table->foreignId('lecturer_id')->nullable()->constrained('lecturers')->onDelete('cascade');
        }
        if (!Schema::hasColumn('products', 'slug')) {
            $table->string('slug')->nullable()->unique()->after('title');
        }

        // 2. Make strict fields nullable (so Admin can create empty shell)
        $table->string('file_url')->nullable()->change();
        $table->decimal('price', 10, 2)->nullable()->change();

        // 3. Admin Flags
        if (!Schema::hasColumn('products', 'is_featured')) {
            $table->boolean('is_featured')->default(false);
        }
        if (!Schema::hasColumn('products', 'is_premium')) {
            $table->boolean('is_premium')->default(false);
        }

        // 4. Soft Deletes
        if (!Schema::hasColumn('products', 'deletion_reason')) {
            $table->text('deletion_reason')->nullable();
        }
        if (!Schema::hasColumn('products', 'deleted_at')) {
            $table->softDeletes();
        }
    });
}

public function down()
{
    Schema::table('products', function (Blueprint $table) {
        $table->dropColumn(['lecturer_id', 'slug', 'is_featured', 'is_premium', 'deletion_reason']);
        $table->dropSoftDeletes();
        // Note: We cannot easily revert "nullable" changes in SQLite/MySQL without raw SQL, 
        // so usually we skip reverting that specific part in simple down methods.
    });
}
};
