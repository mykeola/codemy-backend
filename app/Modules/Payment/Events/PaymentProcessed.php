<?php

namespace App\Modules\Payment\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PaymentProcessed
{
    use Dispatchable, SerializesModels;

    public $paymentData;

    /**
     * Create a new event instance.
     *
     * @param object $paymentData The raw data object from Paystack
     */
    public function __construct($paymentData)
    {
        $this->paymentData = $paymentData;
    }
}