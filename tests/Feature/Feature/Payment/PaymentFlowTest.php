<?php

namespace Tests\Feature\Feature\Payment;

use Tests\TestCase;
use App\Models\User;
use App\Modules\Course\Models\Course;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use App\Modules\Payment\Events\PaymentProcessed;

class PaymentFlowTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test 1: Does the Webhook accept valid data and fire the Event?
     */
    public function test_webhook_validates_signature_and_fires_event()
    {
        Event::fake(); // Stop the actual listener for a second, just check the event

        // 1. Data
        $payload = [
            'event' => 'charge.success',
            'data' => [
                'reference' => 'ref_123456',
                'amount' => 5000000, // 50k in Kobo
                'customer' => ['email' => 'test@example.com'],
                'metadata' => ['course_id' => 1]
            ]
        ];

        // 2. Sign the request (Paystack security requirement)
        $jsonPayload = json_encode($payload);
        $secret = env('PAYSTACK_SECRET_KEY');
        $signature = hash_hmac('sha512', $jsonPayload, $secret);

        // 3. Send the Fake Webhook
        $response = $this->postJson(route('paystack.webhook'), $payload, [
            'x-paystack-signature' => $signature
        ]);

        // 4. Assert
        $response->assertStatus(200);
        
        // Did the Payment Module shout "Payment Processed"?
        Event::assertDispatched(PaymentProcessed::class);
    }

    /**
     * Test 2: Integration - Does the Listener actually grant access in the DB?
     */
    public function test_successful_payment_grants_user_access_to_course()
    {
        // 1. Setup: User and Course
        $user = User::factory()->create(['email' => 'buyer@example.com']);
        $course = Course::factory()->create(['price' => 50000]);

        // 2. Prepare Paystack Payload
        $payload = [
            'event' => 'charge.success',
            'data' => [
                'reference' => 'trx_' . uniqid(),
                'amount' => 5000000, // 50,000 Naira
                'customer' => ['email' => $user->email], // Match the user
                'metadata' => ['course_id' => $course->id] // Match the course
            ]
        ];

        $jsonPayload = json_encode($payload);
        $signature = hash_hmac('sha512', $jsonPayload, env('PAYSTACK_SECRET_KEY'));

        // 3. Fire! (We are NOT faking events here; we want the real Listener to run)
        $this->postJson(route('paystack.webhook'), $payload, [
            'x-paystack-signature' => $signature
        ])->assertStatus(200);

        // 4. THE MOMENT OF TRUTH
        // Check database: Is the user in the 'course_user' table?
        $this->assertDatabaseHas('course_user', [
            'user_id' => $user->id,
            'course_id' => $course->id,
            'access_type' => 'purchased'
        ]);
    }

    public function test_successful_subscription_payment_updates_user_status()
    {
        // 1. Create a generic user (Not a subscriber)
        $user = User::factory()->create([
            'email' => 'subscriber@example.com',
            'is_subscriber' => false,
            'subscription_expires_at' => null
        ]);

        // 2. Prepare Paystack Payload for SUBSCRIPTION
        $payload = [
            'event' => 'charge.success',
            'data' => [
                'reference' => 'sub_' . uniqid(),
                'amount' => 499000, // 4,990 Naira
                'customer' => ['email' => $user->email],
                // Crucial: This metadata triggers the Subscription Listener
                'metadata' => [
                    'type' => 'subscription',
                    'user_id' => $user->id
                ] 
            ]
        ];

        $jsonPayload = json_encode($payload);
        $signature = hash_hmac('sha512', $jsonPayload, env('PAYSTACK_SECRET_KEY'));

        // 3. Fire Webhook
        $this->postJson(route('paystack.webhook'), $payload, [
            'x-paystack-signature' => $signature
        ])->assertStatus(200);

        // 4. Assert User is now a Subscriber
        $user->refresh(); // Reload from DB
        
        $this->assertTrue($user->is_subscriber);
        $this->assertNotNull($user->subscription_expires_at);
        // Ensure expiry is roughly 30 days from now
        $this->assertTrue($user->subscription_expires_at->isFuture());
    }

    /**
     * Test 3: Certificate Retry Flow
     */
    public function test_successful_certificate_retry_payment_increments_attempts()
    {
        // 1. Setup
        $user = User::factory()->create();
        $course = Course::factory()->create();
        
        // Simulate the Transaction created by the Controller
        $reference = 'RETRY-' . uniqid();
        \App\Modules\Subscription\Models\Transaction::create([
            'user_id' => $user->id,
            'course_id' => $course->id,
            'reference' => $reference,
            'amount' => 1000,
            'status' => 'pending',
            'type' => 'certificate_retry'
        ]);

        // 2. Prepare Paystack Payload
        $payload = [
            'event' => 'charge.success',
            'data' => [
                'reference' => $reference, // Match our transaction
                'amount' => 100000, // 1,000 Naira
                'customer' => ['email' => $user->email],
                'metadata' => [
                    'type' => 'certificate_retry', // Trigger the new Listener
                    'course_id' => $course->id,
                    'user_id' => $user->id,
                    'reference' => $reference
                ]
            ]
        ];

        $jsonPayload = json_encode($payload);
        $signature = hash_hmac('sha512', $jsonPayload, env('PAYSTACK_SECRET_KEY'));

        // 3. Fire Webhook
        $this->postJson(route('paystack.webhook'), $payload, [
            'x-paystack-signature' => $signature
        ])->assertStatus(200);

        // 4. ASSERTIONS
        
        // A. Check Transaction Status updated to 'success'
        $this->assertDatabaseHas('transactions', [
            'reference' => $reference,
            'status' => 'success'
        ]);

        // B. Check Certificate Attempts (Assuming table is 'certificate_attempts')
        // Note: You might need to check your actual table name in Student Module
        $this->assertDatabaseHas('certificate_attempts', [
            'user_id' => $user->id,
            'course_id' => $course->id,
            'paid_attempts_balance' => 1 // Should be 1 now
        ]);
    }
}