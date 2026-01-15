<?php

// namespace App\Modules\Marketplace\Listeners;

// use App\Modules\Payment\Events\PaymentProcessed;
// use App\Modules\Marketplace\Models\Order;
// use App\Models\User;
// use Illuminate\Contracts\Queue\ShouldQueue;
// use Illuminate\Support\Facades\Log;
// use Illuminate\Support\Facades\DB;

// class ProcessMarketplaceOrderListener implements ShouldQueue
// {
//     public function __invoke(PaymentProcessed $event): void
//     {
//         Log::info("Processing Marketplace Order: Start");

//         $data = $event->paymentData;
//         Log::info('Marketplace Payment Data', (array) $data);
//         $metadata = isset($data->metadata) ? (object) $data->metadata : null;

//         // CHECK TYPE
//         if ($metadata && isset($metadata->type) && $metadata->type === 'marketplace_checkout') {
            
//             $orderId = $metadata->order_id;
//             Log::info("Processing Marketplace Order: {$orderId}");

//             $order = Order::with('items')->find($orderId);
//             $user = User::find($metadata->user_id);

//             if ($order && $user && $order->status !== 'paid') {
                
//                 DB::transaction(function () use ($order, $user) {
//                     // 1. Mark Order as Paid
//                     $order->update(['status' => 'paid']);

//                     // 2. Grant Access to Every Product in the Order
//                     foreach ($order->items as $item) {
//                         // Use syncWithoutDetaching to prevent errors if they bought it before
//                         DB::table('product_user')->insertOrIgnore([
//                             'user_id' => $user->id,
//                             'product_id' => $item->product_id,
//                             'purchased_at' => now(),
//                             'reference' => $data->reference
//                         ]);
//                     }
//                 });

//                 Log::info("Marketplace Order {$orderId} Fulfilled for User {$user->email}");
//             }
//         }
//     }
// }


namespace App\Modules\Marketplace\Listeners;

use App\Modules\Payment\Events\PaymentProcessed;
use App\Modules\Marketplace\Models\Order;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use App\Modules\Earning\Services\EarningService;

class ProcessMarketplaceOrderListener implements ShouldQueue
{
    // public function __invoke(PaymentProcessed $event): void
    // {
    //     Log::info("Processing Marketplace Order: Start");

    //     // 🚀 THE FIX: Normalize the object into an associative array
    //     $data = json_decode(json_encode($event->paymentData), true);
    //     Log::info('Marketplace Payment Data Normalised', $data);

    //     // Safely extract metadata as an object for easy property access
    //     $metadata = (object) ($data['metadata'] ?? []);

    //     // Ensure this is a marketplace checkout
    //     if (!$metadata || ($metadata->type ?? null) !== 'marketplace_checkout') {
    //         Log::info('Listener: Skipped. Type is: ' . ($metadata->type ?? 'none'));
    //         return;
    //     }

    //     $orderId = $metadata->order_id ?? null;
    //     $userId  = $metadata->user_id ?? null;

    //     Log::info("Processing Marketplace Order: {$orderId}");

    //     $order = Order::with('items.product')->find($orderId);
    //     $user  = User::find($userId);

    //     if (!$order || !$user) {
    //         Log::error('Marketplace Order/User not found', compact('orderId', 'userId'));
    //         return;
    //     }

    //     if ($order->status === 'paid') {
    //         Log::info("Marketplace Order {$orderId} already processed");
    //         return;
    //     }

    //     DB::transaction(function () use ($order, $user, $data) {

    //         // 1. Mark order as paid
    //         $order->update(['status' => 'paid']);

    //         // 2. Grant access to products
    //         foreach ($order->items as $item) {
    //             DB::table('product_user')->insertOrIgnore([
    //                 'user_id'      => $user->id,
    //                 'product_id'   => $item->product_id,
    //                 'purchased_at' => now(),
    //                 // 'reference'    => $data->reference,
    //             ]);
    //         }
    //         // 3. 🚀 NEW: Credit the Lecturers
    //             // We inject the EarningService logic here
    //             app(EarningService::class)->recordMarketplaceEarnings($order, $data['reference']);
    //     });

    //     Log::info("Marketplace Order {$orderId} fulfilled for {$user->email} and Lecuturer credited");
    // }

    public function __invoke(PaymentProcessed $event): void
{
    $data = json_decode(json_encode($event->paymentData), true);
    $metadata = (object) ($data['metadata'] ?? []);
    $reference = $data['reference'] ?? 'N/A';

    // 🚀 FIX 1: MARK AS SUCCESS IMMEDIATELY
    // This stops the 'Pending' status in your DB
    \App\Modules\Subscription\Models\Transaction::where('reference', $reference)
        ->update(['status' => 'success']);

    if (isset($metadata->type) && $metadata->type === 'marketplace_checkout') {
        
        // 🚀 FIX 2: EAGER LOAD PRODUCTS
        // This ensures the EarningService sees the prices and lecturer IDs
        $order = Order::with('items.product')->find($metadata->order_id);

        if ($order && $order->status !== 'paid') {
            DB::transaction(function () use ($order, $reference) {
                $order->update(['status' => 'paid']);

                foreach ($order->items as $item) {
                    DB::table('product_user')->insertOrIgnore([
                        'user_id' => $order->user_id,
                        'product_id' => $item->product_id,
                        'purchased_at' => now(),
                        // 'reference' => $reference
                    ]);
                }

                // Credit Lecturers
                app(EarningService::class)->recordMarketplaceEarnings($order, $reference);
            });
        }
    }
}
}
