<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('earnings', function (Blueprint $table) {
            $table->id();
            
            // 1. Who gets the money? (Lecturers Table)
            $table->foreignId('lecturer_id')->constrained('lecturers')->onDelete('cascade');
            
            // 2. Who paid/triggered it? (Students/Users Table)
            // Nullable because sometimes the platform might pay bonuses directly
            $table->foreignId('payer_id')->nullable()->constrained('users')->onDelete('set null');

            // 3. Financials
            $table->decimal('amount', 12, 2); // The Lecturer's Cut
            $table->decimal('platform_fee', 12, 2); // Edupath's Cut
            
            // 4. What is this earning for? (Polymorphic: Course or Product)
            $table->morphs('earnable'); // Creates 'earnable_id' and 'earnable_type'
            
            // 5. Context & Status
            // Types: 'direct_sale', 'subscription_retainer', 'subscription_engagement'
            $table->string('type')->index(); 
            
            $table->string('transaction_reference')->nullable()->index(); // Paystack Ref
            $table->enum('status', ['pending', 'paid', 'refunded'])->default('pending');
            
            $table->timestamps();
            
            // 6. Constraints
            // Prevent double-paying engagement bonus for the same user/course pair
            // A specific user can only generate ONE 'subscription_engagement' earning for a specific course
            // We use a partial unique index logic in the Service, or simple application checks.
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('earnings');
    }
};