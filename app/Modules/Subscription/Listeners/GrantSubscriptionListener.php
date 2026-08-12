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

            if (!$user && isset($data->customer->email)) {
                $user = User::where('email', $data->customer->email)->first();
            }

            if ($user) {
                Log::info("Listener: Found User ID: " . $user->id);

                $planType = $metadata->plan_type ?? 'monthly';
                $days = ($planType === 'yearly') ? 365 : 30;
                $newExpiry = now()->addDays($days);

                $user->update([
                    'is_subscriber' => true,
                    'subscription_plan' => $planType,
                    'subscription_expires_at' => $newExpiry
                ]);

                Log::info("Listener: User {$user->id} is now a subscriber ({$planType}) for {$days} days until {$newExpiry}");

            } else {
                Log::error("Listener: User ID {$userId} not found in database.");
            }
        } else {
            Log::info("Listener: Skipped. Type is: " . ($metadata->type ?? 'null'));
        }


    }
}