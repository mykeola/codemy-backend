<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Event;
use App\Modules\Payment\Events\PaymentProcessed;
use App\Modules\Course\Listeners\GrantAccessListener;
use App\Modules\Subscription\Listeners\GrantSubscriptionListener; // Add Import
use App\Modules\Student\Listeners\GrantCertificateRetryListener; // Import
use App\Modules\Marketplace\Listeners\ProcessMarketplaceOrderListener;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Connect the Event to the Listener
        Event::listen(
            PaymentProcessed::class,
            GrantAccessListener::class
        );
        // Connect the Event to the Listener
        Event::listen(
            PaymentProcessed::class,
            GrantSubscriptionListener::class
        );

        Event::listen(
            PaymentProcessed::class, 
            GrantCertificateRetryListener::class
        );

        Event::listen(
            PaymentProcessed::class, 
            ProcessMarketplaceOrderListener::class
        );

    }
}
