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
    
    /**
     * Calculate how much a single course slot is worth based on dynamic premium quota
     * and the specific plan the user is on (Monthly vs Yearly).
     */
    private function getSubSlotValue(User $user)
    {
        $settings = \App\Modules\Admin\Models\SystemSetting::current();
        
        // Use the actual plan price from settings
        $planPrice = ($user->subscription_plan === 'yearly') 
            ? ($settings->yearly_subscription_price / 12) 
            : $settings->monthly_subscription_price;

        $quota = $settings->premium_monthly_quota ?: 100;
        
        return $planPrice / $quota;
    }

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
        Log::info("Earning: Direct Sale recorded for {$item->title} (₦{$lecturerShare}) | Ref: {$uniqueRef}");
    }

    /**
     * Scenario B: Subscription Claim (Consolidated 80% immediate payment)
     * Replaces old split between Retainer and Engagement Bonus.
     */
    public function recordSubscriptionClaim(Course $course, User $user, $transactionRef)
    {
        // 1. Calculate slot value based on current user plan and system settings
        $slotValue = $this->getSubSlotValue($user);
        
        // 2. Logic for Share: 
        // If course is free tier -> platform gets 100%
        // If course is premium -> lecturer gets 80%, platform gets 20%
        if ($course->is_free_tier) {
            $lecturerShare = 0;
            $platformShare = $slotValue;
            Log::info("Platform Earning (Free Tier Claim): 100% share for Course {$course->id}");
        } else {
            $lecturerShare = $slotValue * self::DIRECT_SALE_LECTURER_PERCENT;
            $platformShare = $slotValue * (1 - self::DIRECT_SALE_LECTURER_PERCENT);
        }

        $uniqueRef = $transactionRef . '-CLAIM-C' . $course->id;

        return DB::transaction(function () use ($course, $user, $lecturerShare, $platformShare, $uniqueRef) {
            if (Earning::where('transaction_reference', $uniqueRef)->exists()) {
                Log::info("Skipped Duplicate Claim Earning: $uniqueRef");
                return;
            }

            Earning::create([
                'lecturer_id' => $course->lecturer_id,
                'payer_id' => $user->id,
                'amount' => $lecturerShare,
                'platform_fee' => $platformShare,
                'earnable_type' => Course::class,
                'earnable_id' => $course->id,
                'type' => 'subscription_claim',
                'transaction_reference' => $uniqueRef,
                'status' => 'paid'
            ]);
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

   
}