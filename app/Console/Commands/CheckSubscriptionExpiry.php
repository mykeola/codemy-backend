<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class CheckSubscriptionExpiry extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'subscriptions:check-expiry';
    protected $description = 'Check and notify users about upcoming or recent subscription expirations.';

    public function handle()
    {
        $this->info('Starting subscription expiry check...');

        $reminders = [7, 3, 1];

        foreach ($reminders as $days) {
            $users = \App\Models\User::where('is_subscriber', true)
                ->whereDate('subscription_expires_at', now()->addDays($days)->toDateString())
                ->get();

            foreach ($users as $user) {
                \Illuminate\Support\Facades\Mail::to($user->email)
                    ->queue(new \App\Mail\SubscriptionExpiryNotification($user, $days));
                $this->line("Queued {$days}-day reminder for {$user->email}");
            }
        }

        // Handle Actual Expiry
        $expiredUsers = \App\Models\User::where('is_subscriber', true)
            ->where('subscription_expires_at', '<', now())
            ->get();

        foreach ($expiredUsers as $user) {
            $user->update(['is_subscriber' => false]);
            
            \Illuminate\Support\Facades\Mail::to($user->email)
                ->queue(new \App\Mail\SubscriptionExpiryNotification($user, 0));
            
            $this->warn("Handled expiry for {$user->email}");
        }

        $this->info('Subscription expiry check completed.');
    }
}
