<?php

namespace App\Modules\Course\Listeners;

use App\Modules\Payment\Events\PaymentProcessed;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;
use App\Modules\Earning\Services\EarningService;
use App\Modules\Course\Models\Course;
use App\Modules\Subscription\Models\Transaction;

class GrantAccessListener implements ShouldQueue
{
    protected $earningService;

    public function __construct(EarningService $earningService)
    {
        $this->earningService = $earningService;
    }

    public function __invoke(PaymentProcessed $event): void
    {
        // 1. Normalize the data into an array for consistent access
        // This prevents the "read property on array" error
        $data = json_decode(json_encode($event->paymentData), true);
        
        // 2. Safely extract metadata as an object for your existing logic
        $metadata = (object) ($data['metadata'] ?? []);

        Log::info("GrantAccessListener checking Ref: " . ($data['reference'] ?? 'N/A'));

        // 3. Check if this is a course purchase
        if (isset($metadata->course_id)) {
            
            // ✅ USE ARRAY ACCESS FOR THE PAYSTACK DATA
            $email = $data['customer']['email'] ?? null;
            $amountPaid = ($data['amount'] ?? 0) / 100;
            $courseId = $metadata->course_id;
            $reference = $data['reference'];

            // Find User
            $user = User::where('email', $email)->first();

            if ($user) {
                Log::info("GrantAccessListener: User found - ID: {$user->id}, Course: {$courseId}");

                // 4. Update Transaction Status in Ledger
                Transaction::where('reference', $reference)->update(['status' => 'success']);

                // 5. Grant Access safely
                $user->purchasedCourses()->syncWithoutDetaching([
                    $courseId => [
                        'access_type' => 'purchased',
                        'price_paid' => $amountPaid,
                        'purchased_at' => now(),
                        'reference' => $reference
                    ]
                ]);

                Log::info("Modular Access Granted: User {$user->id} -> Course {$courseId}");

                // 6. Record Earning for Lecturer
                $course = Course::find($courseId);
                if ($course) {
                    $this->earningService->recordDirectSale(
                        $course, 
                        $user->id, 
                        $reference
                    );
                }

            } else {
                Log::error("GrantAccessListener: User not found with email: {$email}");
            }
        } else {
            Log::info("GrantAccessListener: Skipped. No course_id in metadata.");
        }
    }
}