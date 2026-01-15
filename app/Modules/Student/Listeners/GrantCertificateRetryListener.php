<?php

namespace App\Modules\Student\Listeners;

use App\Modules\Payment\Events\PaymentProcessed;
use App\Modules\Student\Models\CertificateAttempt;
use App\Modules\Subscription\Models\Transaction; // To update status
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

class GrantCertificateRetryListener implements ShouldQueue
{
    public function __invoke(PaymentProcessed $event): void
    {
        $data = $event->paymentData;
        
        // Helper to safely get object
        $metadata = isset($data->metadata) ? (object) $data->metadata : null;

        // Check if this is a RETRY payment
        if ($metadata && isset($metadata->type) && $metadata->type === 'certificate_retry') {
            
            Log::info("Processing Certificate Retry for Ref: " . ($metadata->reference ?? 'N/A'));

            // 1. Update Transaction Status (Mark as Paid)
            if (isset($metadata->reference)) {
                Transaction::where('reference', $metadata->reference)
                           ->update(['status' => 'success']);
            }

            // 2. Grant the Attempt
            if (isset($metadata->user_id) && isset($metadata->course_id)) {
                 $record = CertificateAttempt::firstOrCreate(
                    ['user_id' => $metadata->user_id, 'course_id' => $metadata->course_id]
                );

                $record->increment('paid_attempts_balance');
                
                Log::info("Retry granted for User {$metadata->user_id} on Course {$metadata->course_id}");
            }
        }
    }
}