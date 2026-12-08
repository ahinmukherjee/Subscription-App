<?php

namespace App\Console\Commands;

use App\Events\SubscriptionExpired;
use App\Models\Subscription;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Artisan command: php artisan subscriptions:expire
 *
 * Marks every active subscription whose ends_at has passed as 'expired'.
 * Dispatches SubscriptionExpired event per subscription (Task 3 extension point).
 * Runs idempotently — safe to call multiple times.
 * Configured to run every minute via the Laravel scheduler (routes/console.php).
 */
class ExpireSubscriptions extends Command
{
    protected $signature   = 'subscriptions:expire';
    protected $description = 'Expire active subscriptions whose end date has passed.';

    public function handle(): int
    {
        $expiredSubscriptions = Subscription::where('status', 'active')
            ->where('ends_at', '<=', now())
            ->get();

        if ($expiredSubscriptions->isEmpty()) {
            $this->info('No subscriptions to expire.');
            return self::SUCCESS;
        }

        foreach ($expiredSubscriptions as $subscription) {
            $subscription->update(['status' => 'expired']);

            // Task 3 extension point: attach a listener to this event
            // in AppServiceProvider to send FCM push notifications.
            SubscriptionExpired::dispatch($subscription);
        }

        $count = $expiredSubscriptions->count();
        Log::info("subscriptions:expire — marked {$count} subscription(s) as expired.");
        $this->info("Expired {$count} subscription(s).");

        return self::SUCCESS;
    }
}
