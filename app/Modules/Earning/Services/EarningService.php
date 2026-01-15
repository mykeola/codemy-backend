<?php 

namespace App\Modules\Earning\Services;

use App\Modules\Earning\Models\Earning;
use App\Modules\Course\Models\Course;
use App\Modules\Marketplace\Models\Product;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use App\Models\User;
use Illuminate\Support\Facades\DB; // 🚀 New: For atomic transactions

class EarningService
{
    // Configuration Constants
    const DIRECT_SALE_LECTURER_PERCENT = 0.80;
    
    // Subscription Math
    const SUB_PRICE = 4990;
    const SUB_POOL_SIZE = 100;
    const SUB_SLOT_VALUE = self::SUB_PRICE / self::SUB_POOL_SIZE; // 49.90 Naira
    
    const RETAINER_PERCENT = 0.30; // 30% of SUB_SLOT_VALUE
    const ENGAGEMENT_PERCENT = 0.50; // 50% of SUB_SLOT_VALUE

    /**
     * Scenario A: Direct Sale (Marketplace or Paid Course)
     */
    public function recordDirectSale($item, $userId, $transactionRef)
    {
        // --- 🛡️ GUARD CLAUSE ---
        // If it's a course, check if it's explicitly marked as free tier
        if ($item instanceof Course && $item->is_free_tier) {
            Log::warning("Blocked Direct Sale Earning: Course {$item->id} is a Free Tier course.");
            return;
        }

        $price = $item->price;
        
        // Safety: If free, no earnings
        if ($price <= 0) return;

        // Ensure lecturer exists
    if (empty($item->lecturer_id)) {
        Log::warning("Blocked Direct Sale Earning: Item {$item->id} has no lecturer.");
        return;
    }


        // --------------------------------------------------
    // 🔐 MAKE REFERENCE UNIQUE PER ITEM
    // --------------------------------------------------

    $itemType = class_basename($item); // Course | Product
    $uniqueRef = $transactionRef . '-' . strtoupper($itemType[0]) . $item->id;

        // Check duplicates
        if (Earning::where('transaction_reference', $transactionRef)->exists()) {
            Log::info("Skipped Duplicate Earning for Ref: $transactionRef");
            return;
        }

        $lecturerShare = $price * self::DIRECT_SALE_LECTURER_PERCENT;
        $platformShare = $price * (1 - self::DIRECT_SALE_LECTURER_PERCENT);

        // Earning::create([
        //     'lecturer_id' => $item->lecturer_id,
        //     'payer_id' => $userId,
        //     'amount' => $lecturerShare,
        //     'platform_fee' => $platformShare,
        //     'earnable_type' => get_class($item),
        //     'earnable_id' => $item->id,
        //     'type' => 'direct_sale',
        //     'transaction_reference' => $transactionRef,
        //     'status' => 'paid'
        // ]);

         DB::transaction(function () use (
        $item,
        $userId,
        $lecturerShare,
        $platformShare,
        $uniqueRef
    ) {

        Earning::create([
            'lecturer_id'           => $item->lecturer_id,
            'payer_id'              => $userId,
            'amount'                => $lecturerShare,
            'platform_fee'          => $platformShare,
            'earnable_type'         => get_class($item),
            'earnable_id'           => $item->id,
            'type'                  => 'direct_sale',
            'transaction_reference' => $uniqueRef,
            'status'                => 'paid',
        ]);

        // ✅ Update Wallet
        // $this->updateWallet($item->lecturer_id, $lecturerShare);
         });
        Log::info("Earning: Direct Sale recorded for {$item->title} (₦{$lecturerShare})  | Ref: {$uniqueRef}");
    }

    /**
     * Scenario B1: Subscription Retainer
     * Triggered by: Subscription Success (GrantSubscriptionListener)
     */
    // public function recordSubscriptionRetainer(Course $course, $userId, $transactionRef)
    // {
    //     // --- 🛡️ GUARD CLAUSE ---
    //     // Engagement bonuses should NEVER be paid for globally free courses
    //     if ($course->is_free_tier) {
    //         return;
    //     }
        
    //     // --- ✅ FIX: IDEMPOTENCY CHECK ---
    //     // Ensure we haven't already paid a retainer for this course on this specific transaction
    //     $exists = Earning::where('transaction_reference', $transactionRef)
    //         ->where('earnable_id', $course->id)
    //         ->where('type', 'subscription_retainer')
    //         ->exists();

    //     if ($exists) {
    //         Log::info("Skipped duplicate retainer for course {$course->id} on ref {$transactionRef}");
    //         return;
    //     }

    //     $lecturerShare = self::SUB_SLOT_VALUE * self::RETAINER_PERCENT; // ~14.97
    //     $platformShare = self::SUB_SLOT_VALUE * (1 - self::RETAINER_PERCENT);

    //     Earning::create([
    //         'lecturer_id' => $course->lecturer_id,
    //         'payer_id' => $userId,
    //         'amount' => $lecturerShare,
    //         'platform_fee' => $platformShare,
    //         'earnable_type' => Course::class,
    //         'earnable_id' => $course->id,
    //         'type' => 'subscription_retainer',
    //         'transaction_reference' => $transactionRef,
    //         'status' => 'paid'
    //     ]);
    // }

    public function recordSubscriptionRetainer(Course $course, $userId, $transactionRef)
    {
        if ($course->is_free_tier) return;
        
        // 🚀 THE FIX: Append Course ID to make the reference unique for this specific earning row
        $uniqueEarningRef = $transactionRef . '-C' . $course->id;

        return DB::transaction(function () use ($course, $userId, $uniqueEarningRef) {
            
            // Check if THIS specific course earning exists for this sub
            if (Earning::where('transaction_reference', $uniqueEarningRef)->exists()) {
                return;
            }

            $lecturerShare = self::SUB_SLOT_VALUE * self::RETAINER_PERCENT;
            $platformShare = self::SUB_SLOT_VALUE * (1 - self::RETAINER_PERCENT);

            Earning::create([
                'lecturer_id' => $course->lecturer_id,
                'payer_id' => $userId,
                'amount' => $lecturerShare,
                'platform_fee' => $platformShare,
                'earnable_type' => Course::class,
                'earnable_id' => $course->id,
                'type' => 'subscription_retainer',
                'transaction_reference' => $uniqueEarningRef, // ✅ Now Unique
                'status' => 'paid'
            ]);

            // ✅ Update Wallet
            // $this->updateWallet($course->lecturer_id, $lecturerShare);
        });
    }

    /**
     * Scenario B2: Subscription Engagement
     * Triggered by: Student clicking "Start Course" or "Enroll"
     */
    // public function recordSubscriptionEngagement(Course $course, $userId)
    // {
    //     // --- 🛡️ GUARD CLAUSE ---
    //     // Engagement bonuses should NEVER be paid for globally free courses
    //     if ($course->is_free_tier) {
    //         return;
    //     }
        
    //     $user = User::find($userId);
    //     $cycleStart = Carbon::parse($user->subscription_expires_at)->subDays(30);

    //     // 1. Check Double Payment Rule
    //     $exists = Earning::where('payer_id', $userId)
    //         ->where('earnable_id', $course->id)
    //         // ->where('earnable_type', Course::class)
    //         ->where('type', 'subscription_engagement')
    //         ->where('created_at', '>=', $cycleStart)
    //         ->exists();

    //     if ($exists) {
    //         return; // Already paid the bonus, exit silently.
    //     }

    //     // 2. Calculate Bonus
    //     $lecturerShare = self::SUB_SLOT_VALUE * self::ENGAGEMENT_PERCENT; // ~24.95
    //     $platformShare = 0;

    //     Earning::create([
    //         'lecturer_id' => $course->lecturer_id,
    //         'payer_id' => $userId,
    //         'amount' => $lecturerShare,
    //         'platform_fee' => $platformShare,
    //         'earnable_type' => Course::class,
    //         'earnable_id' => $course->id,
    //         'type' => 'subscription_engagement',
    //         'transaction_reference' => 'ENGAGE-' . uniqid(),
    //         'status' => 'paid'
    //     ]);

    //     Log::info("Earning: Engagement Bonus recorded for {$course->title} (₦{$lecturerShare})");
    // }

    public function recordSubscriptionEngagement(Course $course, $userId)
    {
        Log::info("Subscription Engagement for {$course->title}");

        if ($course->is_free_tier) return;
        
        $user = User::find($userId);
        if (!$user || !$user->subscription_expires_at) return;

        // ✅ FIX: Calculate the start of the current 30-day window
        $cycleStart = Carbon::parse($user->subscription_expires_at)->subDays(30);

        return DB::transaction(function () use ($course, $user, $cycleStart) {
            
            $exists = Earning::where('payer_id', $user->id)
                ->where('earnable_id', $course->id)
                ->where('type', 'subscription_engagement')
                ->where('created_at', '>=', $cycleStart) // ✅ Cycle-based check
                ->exists();

            if ($exists) return;

            $lecturerShare = self::SUB_SLOT_VALUE * self::ENGAGEMENT_PERCENT;
            
            Earning::create([
                'lecturer_id' => $course->lecturer_id,
                'payer_id' => $user->id,
                'amount' => $lecturerShare,
                'platform_fee' => 0,
                'earnable_type' => Course::class,
                'earnable_id' => $course->id,
                'type' => 'subscription_engagement',
                'transaction_reference' => 'ENGAGE-' . uniqid(),
                'status' => 'paid'
            ]);

            // ✅ Update Wallet
            // $this->updateWallet($course->lecturer_id, $lecturerShare);

            Log::info("Earning: Engagement Bonus recorded for {$course->title} (₦{$lecturerShare})");
        });
    }
    

    /**
 * Scenario C: Marketplace Order (Multiple Products)
 */
public function recordMarketplaceEarnings($order, $transactionRef)
{
    return DB::transaction(function () use ($order, $transactionRef) {
        
        // Load items if they aren't already loaded
        $order->load('items.product');

        foreach ($order->items as $item) {

            Log::info("Processing Earning for Item ID: {$item->id}", [
            'item_price_field' => $item->price,
            'fallback_product_price' => $item->product->price ?? 'N/A'
        ]);

            $product = $item->product;
            
            // Generate a unique ref for this specific product in the order
            // Example: SUB-123-ORDER-5-PROD-10
            $uniqueRef = $transactionRef . "-ORD-{$order->id}-P{$product->id}";

            // Check for duplicates
            if (Earning::where('transaction_reference', $uniqueRef)->exists()) {
                continue;
            }

            // Calculate shares (using your 80/20 constant)
            $price = $item->price; // Use the price stored in the order item
            $lecturerShare = $price * self::DIRECT_SALE_LECTURER_PERCENT;
            $platformShare = $price * (1 - self::DIRECT_SALE_LECTURER_PERCENT);

            Earning::create([
                'lecturer_id' => $product->lecturer_id,
                'payer_id' => $order->user_id,
                'amount' => $lecturerShare,
                'platform_fee' => $platformShare,
                'earnable_type' => get_class($product),
                'earnable_id' => $product->id,
                'type' => 'marketplace_sale',
                'transaction_reference' => $uniqueRef,
                'status' => 'paid'
            ]);

            // ✅ Update the individual lecturer's wallet
            // $this->updateWallet($product->lecturer_id, $lecturerShare);
            
            Log::info("Marketplace Earning: Credited Lecturer {$product->lecturer_id} for Product {$product->id}");
        }
    });
}

    /**
     * Helper to update the Lecturer's Wallet Balance
     */
    // private function updateWallet($lecturerId, $amount)
    // {
    //     $wallet = LecturerWallet::firstOrCreate(['lecturer_id' => $lecturerId]);
    //     $wallet->increment('current_balance', $amount);
    // }


}