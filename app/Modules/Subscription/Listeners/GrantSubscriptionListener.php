<?php

namespace App\Modules\Subscription\Listeners;

use App\Modules\Payment\Events\PaymentProcessed;
use App\Modules\Subscription\Models\Transaction;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;
use App\Modules\Course\Models\Course;
use App\Modules\Earning\Services\EarningService;

class GrantSubscriptionListener implements ShouldQueue
{
    protected $earningService;

    public function __construct(EarningService $earningService)
    {
        $this->earningService = $earningService;
    }

    public function __invoke(PaymentProcessed $event): void
    {
        $data = $event->paymentData;
        $metadata = isset($data->metadata) ? (object) $data->metadata : null;

        Log::info("Listener Triggered for Ref: " . ($data->reference ?? 'No Ref'));

        if (!$metadata) {
            Log::warning("Listener: No metadata found in payment data.");
            return;
        }

        // Check for subscription type
        if (isset($metadata->type) && $metadata->type === 'subscription') {
            Log::info("Listener: Type is subscription. Processing...");

            // 1. Update Transaction Status
            $updated = Transaction::where('reference', $data->reference)
                ->update(['status' => 'success']);
            
            Log::info("Listener: Transaction status update result: " . ($updated ? 'Success' : 'Failed (Ref not found in DB)'));

            // 2. Find User
            $userId = $metadata->user_id ?? null;
            $user = User::find($userId);

            if ($user) {
                Log::info("Listener: Found User ID: " . $user->id);

                $newExpiry = now()->addDays(30);

                $user->update([
                    'is_subscriber' => true,
                    'subscription_expires_at' => $newExpiry
                ]);

                Log::info("Listener: User {$user->id} is now a subscriber until {$newExpiry}");


                // 👇 NEW: ALLOCATE 100 RANDOM COURSES & PAY RETAINERS
            
                // 1. Find 100 random courses eligible for subscription (price is null/0)
                $poolCourses = Course::where('is_published', true)
                    ->where('is_free_tier', false)
                    ->where(function($q) {
                        $q->whereNull('price')->orWhere('price', 0);
                    })
                    ->inRandomOrder()
                    ->limit(100)
                    ->get();

                // 2. Prepare Data for Pivot Table (course_user)
                // We use 'access_type' => 'subscription_pool' to distinguish these
                $pivotData = [];

                foreach ($poolCourses as $course) {
                    $pivotData[$course->id] = [
                        'access_type' => 'subscription_pool',
                        'price_paid' => 0, // Student didn't pay for this specific course directly
                        'created_at' => now(),
                        'updated_at' => now()
                    ];
                    
                    // 3. PAY RETAINER IMMEDIATELY
                    $this->earningService->recordSubscriptionRetainer(
                        $course, 
                        $user->id, 
                        $data->reference
                    );
                }

                // 4. Attach to User (Sync without detaching purchased courses)
                // Note: In a real "Refreshed Monthly" scenario, you might want to detach OLD 'subscription_pool' entries first.
                // For now, we just add them.
                $user->purchasedCourses()->syncWithoutDetaching($pivotData);

                Log::info("Allocated " . $poolCourses->count() . " courses to User {$user->id} and recorded retainers.");


            } else {
                Log::error("Listener: User ID {$userId} not found in database.");
            }
        } else {
            Log::info("Listener: Skipped. Type is: " . ($metadata->type ?? 'null'));
        }


    }
}