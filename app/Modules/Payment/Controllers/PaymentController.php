<?php

// namespace App\Modules\Payment\Controllers;

// use App\Http\Controllers\Controller;
// use Illuminate\Http\Request;
// use Illuminate\Support\Facades\Log;
// use App\Modules\Payment\Services\PaystackService;
// use App\Modules\Payment\Events\PaymentProcessed;
// use App\Models\User;
// use App\Modules\Subscription\Models\Transaction;
// use Carbon\Carbon;
// use App\Modules\Earning\Services\EarningService;

// class PaymentController extends Controller
// {
//     protected $earningService;

//     public function __construct(EarningService $earningService)
//     {
//         $this->earningService = $earningService;
//     }

//     public function handleCallback(Request $request, PaystackService $paystack)
//     {
//         $reference = $request->query('reference');
//         $frontendUrl = env('FRONTEND_URL', 'http://localhost:5173');

//         try {
//             Log::info("Verifying reference: " . $reference);
            
//             // 1. Verify Payment with Paystack
//             $data = $paystack->verifyPayment($reference);

//             if (!$data || ($data['status'] ?? '') !== 'success') {
//                 return redirect($frontendUrl . "/payment/failed?message=VerificationFailed");
//             }

//             // --- 🔥 FIX: PREVENT DOUBLE DISPATCH 🔥 ---
//             // Check if the webhook has already processed this successfully
//             $alreadyProcessed = Transaction::where('reference', $reference)
//                 ->where('status', 'success')
//                 ->exists();

//             // Only dispatch the event if it hasn't been processed yet
//             if (!$alreadyProcessed) {
//                 Log::info("Manual Dispatch: Transaction not yet processed by webhook. Dispatching now.");
//                 PaymentProcessed::dispatch((object)$data);
//             } else {
//                 Log::info("Skipped Manual Dispatch: Transaction {$reference} was already handled by Webhook.");
//             }

//             // 2. Extract Metadata
//             $metadata = $data['metadata'] ?? [];
//             $type = $metadata['type'] ?? 'individual_purchase';
//             $userId = $metadata['user_id'] ?? null;

//             if (!$userId) {
//                 return redirect($frontendUrl . "/payment/failed?message=NoUserFound");
//             }

//             // --- 3. HANDLE SUBSCRIPTIONS DIRECTLY (Visual Fallback) ---
//             if ($type === 'subscription') {
//                 // Manually update Transaction record (Visual update for user immediate feedback)
//                 Transaction::where('reference', $reference)->update(['status' => 'success']);

//                 // Manually upgrade User status (Backup for Listener)
//                 $user = User::find($userId);
//                 if ($user) {
//                     $user->update([
//                         'is_subscriber' => true,
//                         'subscription_expires_at' => Carbon::now()->addDays(30)
//                     ]);
//                     Log::info("Manual Upgrade: User $userId is now a subscriber.");
//                 }

//                 return redirect($frontendUrl . "/payment/success?reference=" . $reference);
//             }

//             // --- 4. HANDLE CERTIFICATE RETRY ---
//             if ($type === 'certificate_retry') {
//                 Transaction::where('reference', $reference)->update(['status' => 'success']);
//                 return redirect($frontendUrl . "/payment/success?reference=" . $reference);
//             }

//             // --- 5. HANDLE INDIVIDUAL COURSE PURCHASE ---
//             $courseId = $metadata['course_id'] ?? null;

//             if ($courseId) {
//                 $user = User::find($userId);
//                 $course = \App\Modules\Course\Models\Course::find($courseId);

//                 if ($user && $course) {
//                     // Check if already purchased to prevent duplicate logic here too
//                     if (!$user->purchasedCourses()->where('course_id', $courseId)->exists()) {
//                         $amountPaid = isset($data['amount']) ? ($data['amount'] / 100) : 0;

//                         $user->purchasedCourses()->attach($courseId, [
//                             'access_type' => 'purchased',
//                             'price_paid' => $amountPaid,
//                             'reference' => $reference,
//                             'created_at' => now(),
//                             'updated_at' => now(),
//                         ]);
                        
//                         Log::info("Success: Course {$course->title} assigned to User {$user->email}");

//                         // Record Earning immediately
//                         // $this->earningService->recordDirectSale(
//                         //     $course, 
//                         //     $user->id, 
//                         //     $reference
//                         // );
//                     }
//                 }
//             }

//             if ($type === 'marketplace_checkout') {
//                 if (isset($metadata['order_id'])) {
//                      \App\Modules\Marketplace\Models\Order::where('id', $metadata['order_id'])
//                         ->update(['status' => 'paid']);
//                 }
//             }

//             return redirect($frontendUrl . "/payment/success?reference=" . $reference);

//         } catch (\Exception $e) {
//             Log::error("Payment Error: " . $e->getMessage());
//             return redirect($frontendUrl . "/payment/failed?message=" . urlencode("System Error"));
//         }
//     }

//     public function handleWebhook(Request $request)
//     {
//         $signature = $request->header('x-paystack-signature');
//         if ($signature !== hash_hmac('sha512', $request->getContent(), env('PAYSTACK_SECRET_KEY'))) {
//             return response()->json(['message' => 'Invalid signature'], 400);
//         }

//         $event = json_decode($request->getContent());

//         if ($event->event === 'charge.success') {
//             PaymentProcessed::dispatch($event->data);
//             Log::info("Payment Webhook Dispatched for: " . $event->data->reference);
//         }

//         return response()->json(['message' => 'Webhook processed'], 200);
//     }

//     public function initializeRetryPayment(Request $request, $courseId, PaystackService $paystack)
//     {
//         $user = $request->user();
//         $amount = 1000; // Fixed price for retry
//         $reference = 'RETRY-' . strtoupper(bin2hex(random_bytes(5)));

//         // 1. Record the pending transaction
//         \App\Modules\Subscription\Models\Transaction::create([
//             'user_id' => $user->id,
//             'course_id' => $courseId,
//             'amount' => $amount,
//             'reference' => $reference,
//             'type' => 'certificate_retry',
//             'status' => 'pending'
//         ]);

//         // 2. Initialize Paystack with metadata
//         $data = $paystack->initializeTransaction($user->email, $amount, [
//             'type' => 'certificate_retry',
//             'course_id' => $courseId,
//             'user_id' => $user->id,
//             'reference' => $reference
//         ]);

//         return response()->json($data);
//     }
// }

namespace App\Modules\Payment\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Modules\Payment\Services\PaystackService;
use App\Modules\Payment\Events\PaymentProcessed;
use App\Modules\Subscription\Models\Transaction;

class PaymentController extends Controller
{
    /**
     * Handle the user redirection back from Paystack.
     * Its ONLY job is to verify the payment status and fire the fulfillment event
     * if it hasn't been fired by the webhook yet.
     */
    public function handleCallback(Request $request, PaystackService $paystack)
    {
        Log::info("User redirected. Verifying Callback: Start");
        $reference = $request->query('reference');
        $frontendUrl = env('FRONTEND_URL', 'http://localhost:5173');
        Log::info("User redirected. Verifying Callback: Second");

        try {
            Log::info("User redirected. Verifying reference: " . $reference);
            
            // 1. Verify Payment status with Paystack API
            $data = $paystack->verifyPayment($reference);

            if (!$data || ($data['status'] ?? '') !== 'success') {
                return redirect($frontendUrl . "/payment/failed?message=VerificationFailed");
            }

            // 2. 🔥 IDEMPOTENCY CHECK 🔥
            // We check the transactions table to see if the Webhook already marked this as success.
            $alreadyProcessed = Transaction::where('reference', $reference)
                ->where('status', 'success')
                ->exists();

            if (!$alreadyProcessed) {
                Log::info("Redirect Path: Transaction not yet processed. Dispatching fulfillment event.");
                
                // This single event triggers ALL Listeners (GrantAccess, GrantSubscription, recordDirectSale, etc.)
                PaymentProcessed::dispatch((object)$data);
            } else {
                Log::info("Redirect Path: Transaction {$reference} was already handled by Webhook. Skipping dispatch.");
            }

            // 3. Redirect user to the success page
            // The Frontend will then fetch the updated user/course state from the API.
            return redirect($frontendUrl . "/payment/success?reference=" . $reference);

        } catch (\Exception $e) {
            Log::error("Payment Callback Error: " . $e->getMessage());
            return redirect($frontendUrl . "/payment/failed?message=" . urlencode("System Error"));
        }
    }

    /**
     * Handle the background server-to-server notification from Paystack.
     */
    public function handleWebhook(Request $request)
    {
        $signature = $request->header('x-paystack-signature');
        
        if ($signature !== hash_hmac('sha512', $request->getContent(), env('PAYSTACK_SECRET_KEY'))) {
            return response()->json(['message' => 'Invalid signature'], 400);
        }

        $event = json_decode($request->getContent());

        if ($event->event === 'charge.success') {
            Log::info("Webhook received. Dispatched fulfillment for: " . $event->data->reference);
            
            // Same event as the redirect. The Listeners handle the logic.
            PaymentProcessed::dispatch($event->data);
        }

        return response()->json(['message' => 'Webhook processed'], 200);
    }

    /**
     * Initialize a payment for a certificate retry penalty.
     */
    public function initializeRetryPayment(Request $request, $courseId, PaystackService $paystack)
    {
        $user = $request->user();
        $amount = 1000; // Fixed price for retry
        $reference = 'RETRY-' . strtoupper(bin2hex(random_bytes(5)));

        // Create the pending transaction record
        Transaction::create([
            'user_id' => $user->id,
            'course_id' => $courseId,
            'amount' => $amount,
            'reference' => $reference,
            'type' => 'certificate_retry',
            'status' => 'pending'
        ]);

        try {
            $data = $paystack->initializeTransaction($user->email, $amount, [
                'type' => 'certificate_retry',
                'course_id' => $courseId,
                'user_id' => $user->id,
                'reference' => $reference
            ]);

            return response()->json($data);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Paystack init failed'], 500);
        }
    }
}