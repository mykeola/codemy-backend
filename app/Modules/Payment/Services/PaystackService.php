<?php

namespace App\Modules\Payment\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PaystackService
{
    protected $baseUrl;
    protected $secretKey;

    public function __construct()
    {
        $this->baseUrl = 'https://api.paystack.co';
        $this->secretKey = env('PAYSTACK_SECRET_KEY');
    }

    /**
     * 1. Initialize Transaction
     */
    public function initializeTransaction($email, $amount, $metadata = [])
    {
        $callbackUrl = route('paystack.callback'); 

        // --- PREPARE PAYLOAD ---
        $payload = [
            'email' => $email,
            'amount' => $amount * 100, // Convert to Kobo
            'metadata' => $metadata,
            'callback_url' => $callbackUrl 
        ];

        // --- 🔥 CRITICAL FIX: Tell Paystack to use our custom reference 🔥 ---
        // If the reference (SUB-...) is inside metadata, move it to the root payload.
        if (isset($metadata['reference'])) {
            $payload['reference'] = $metadata['reference'];
        }

        // --- ADDED TIMEOUT & IPv4 FIXES ---
        $response = Http::withOptions([
            'verify' => false,           // Useful for local XAMPP/SSL issues
            'connect_timeout' => 30,     // Wait 30s to connect
            'timeout' => 60,               // Wait 60s for full response
            'force_ip_resolve' => 'v4',    // Fixes slow DNS handshakes on local machines
        ])
        ->withHeaders([
            'Authorization' => 'Bearer ' . $this->secretKey,
            'Content-Type' => 'application/json',
        ])->post($this->baseUrl . '/transaction/initialize', $payload);

        if ($response->successful()) {
            return $response->json()['data'];
        }

        Log::error("Paystack Init Failed: " . $response->body());
        throw new \Exception('Paystack initialization failed: ' . $response->body());
    }

    /**
     * 2. Verify Transaction
     */
    public function verifyPayment($reference)
    {
        $response = Http::withOptions([
            'verify' => false, 
            'connect_timeout' => 30,
            'timeout' => 60,
            'force_ip_resolve' => 'v4',
        ])
        ->withHeaders([
            'Authorization' => 'Bearer ' . $this->secretKey,
            'Content-Type' => 'application/json',
        ])->get($this->baseUrl . '/transaction/verify/' . $reference);

        Log::info("Paystack Verify Response: " . $response->body());

        if ($response->successful()) {
            return $response->json()['data'];
        }

        return false;
    }
}