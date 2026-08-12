<?php

namespace App\Modules\Subscription\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Carbon\Carbon;
use App\Modules\Payment\Services\PaystackService; 
use App\Modules\Subscription\Models\Transaction;
use App\Modules\Course\Models\Course;
use App\Modules\Student\Models\CertificateAttempt;

class SubscriptionController extends Controller
{
    protected $paystack;

    public function __construct(PaystackService $paystack)
    {
        $this->paystack = $paystack;
    }

    // 1. Start Subscription (Monthly: ₦4,990 | Yearly: ₦49,900)
    public function initiateSubscription(Request $request)
    {
        $user = $request->user();
        $settings = \App\Modules\Admin\Models\SystemSetting::current();
        
        // Validate plan
        $plan = $request->input('plan', 'monthly'); // Default to monthly
        
        $amount = ($plan === 'yearly') ? $settings->yearly_subscription_price : $settings->monthly_subscription_price; 
        $reference = 'SUB-' . Str::random(10);

        Transaction::create([
            'user_id' => $user->id,
            'reference' => $reference,
            'amount' => $amount,
            'status' => 'pending',
            'type' => 'subscription'
        ]);

        try {
            $result = $this->paystack->initializeTransaction(
                $user->email, 
                $amount, 
                [
                    'type' => 'subscription',
                    'plan_type' => $plan, // ✅ Pass plan type to listener
                    'reference' => $reference,
                    'user_id' => $user->id 
                ]
            );

            return response()->json([
                'payment_url' => $result['authorization_url'],
                'reference' => $reference
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Check Internet Connection '], 400);
        }
    }

    // 2. Buy Course (With 10% Subscriber Discount)
    public function initiateCoursePurchase(Request $request, $courseId)
    {
        $user = $request->user();
        $course = Course::findOrFail($courseId);

        if ($course->price === null) {
            return response()->json(['message' => 'This course is free for subscribers.'], 400);
        }

        // Apply Discount
        $amount = $user->is_subscriber ? ($course->price * 0.90) : $course->price;
        $reference = 'CRS-' . Str::random(10);

        Transaction::create([
            'user_id' => $user->id,
            'reference' => $reference,
            'amount' => $amount,
            'status' => 'pending',
            'type' => 'course_purchase',
            'course_id' => $course->id
        ]);

        try {
            $result = $this->paystack->initializeTransaction(
                $user->email, 
                $amount, 
                [
                    'type' => 'course_purchase',
                    'course_id' => $course->id,
                    'reference' => $reference,
                    'user_id' => $user->id // ✅ ADDED THIS (Critical Fix)
                ]
            );

            return response()->json([
                'payment_url' => $result['authorization_url'],
                'reference' => $reference,
                'amount_charged' => $amount
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Paystack error'], 400);
        }
    }

    // 3. Retry Certificate (₦1,000 Penalty)
    public function initiateCertificateRetry(Request $request, $courseId)
    {
        $user = $request->user();
        $amount = 1000;
        $reference = 'RETRY-' . Str::random(10);

        Transaction::create([
            'user_id' => $user->id,
            'reference' => $reference,
            'amount' => $amount,
            'status' => 'pending',
            'type' => 'certificate_retry',
            'course_id' => $courseId
        ]);

        try {
            $result = $this->paystack->initializeTransaction(
                $user->email, 
                $amount, 
                [
                    'type' => 'certificate_retry',
                    'course_id' => $courseId,
                    'reference' => $reference,
                    'user_id' => $user->id // ✅ ADDED THIS (Critical Fix)
                ]
            );

            return response()->json([
                'payment_url' => $result['authorization_url'],
                'reference' => $reference
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Paystack error'], 400);
        }
    }

    // 4. Verify (Read-Only)
    public function verifySubscription(Request $request)
    {
        $reference = $request->reference;
        
        $transaction = Transaction::where('reference', $reference)->first();

        if ($transaction && $transaction->status === 'success') {
            return response()->json(['status' => 'success', 'message' => 'Payment verified']);
        }

        return response()->json(['status' => 'pending', 'message' => 'Verification in progress (Wait for Webhook)']);
    }
}