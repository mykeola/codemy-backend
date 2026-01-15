<?php

namespace App\Modules\Marketplace\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use App\Modules\Payment\Services\PaystackService;
use App\Modules\Marketplace\Models\Product;
use App\Modules\Marketplace\Models\Order;
use App\Modules\Marketplace\Models\OrderItem;
use App\Modules\Subscription\Models\Transaction;

class CheckoutController extends Controller
{
    protected $paystack;

    public function __construct(PaystackService $paystack)
    {
        $this->paystack = $paystack;
    }

    public function checkout(Request $request)
    {
        $user = $request->user();
        
        // 1. Validate Cart (Frontend sends array of product IDs)
        $request->validate([
            'product_ids' => 'required|array',
            'product_ids.*' => 'exists:products,id'
        ]);

        $productIds = $request->product_ids;
        $products = Product::whereIn('id', $productIds)->get();

        if ($products->isEmpty()) {
            return response()->json(['message' => 'Cart is empty'], 400);
        }

        // 2. Calculate Total
        $totalAmount = $products->sum('price');
        $reference = 'MKT-' . strtoupper(Str::random(10));

        // 3. Create Pending Order
        $order = Order::create([
            'user_id' => $user->id,
            'reference' => $reference,
            'total_amount' => $totalAmount,
            'status' => 'pending'
        ]);

        // 4. Save Items
        foreach ($products as $product) {
            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $product->id,
                'price' => $product->price
            ]);
        }

        // 🚀 3. RECORD THE TRANSACTION (Subscription/Ledger Module)
        // This ensures the PaymentController can find and verify this payment later.
        Transaction::create([
            'user_id'   => $user->id,
            'order_id'  => $order->id,
            'amount'    => $totalAmount,
            'reference' => $reference,
            'type'      => 'marketplace_checkout',
            'status'    => 'pending'
        ]);

        // 5. Initialize Paystack
        try {
            // WE SEND A NEW METADATA TYPE: 'marketplace_checkout'
            $paymentData = $this->paystack->initializeTransaction(
                $user->email, 
                $totalAmount, 
                [
                    'type' => 'marketplace_checkout', // <--- THE KEY
                    'order_id' => $order->id,         // <--- THE ID
                    'user_id' => $user->id,
                    'reference' => $reference
                ]
            );

            return response()->json([
                'payment_url' => $paymentData['authorization_url'],
                'reference' => $reference
            ]);

        } catch (\Exception $e) {
            return response()->json(['message' => 'Payment init failed'], 500);
        }
    }
}