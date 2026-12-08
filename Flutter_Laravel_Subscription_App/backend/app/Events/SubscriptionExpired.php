<?php

namespace App\Events;

use App\Models\Subscription;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Fired when a subscription transitions to 'expired'.
 *
 * Task 3 preparation: Listen to this event in a future listener
 * (e.g. App\Listeners\SendSubscriptionExpiredNotification) to send
 * FCM push notifications without modifying the expiry command.
 *
 * Example listener registration (AppServiceProvider):
 *   Event::listen(SubscriptionExpired::class, SendSubscriptionExpiredNotification::class);
 */
class SubscriptionExpired
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly Subscription $subscription,
    ) {}
}
