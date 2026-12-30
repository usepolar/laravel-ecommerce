<?php

namespace Polar\Ecommerce\Listeners;

use Illuminate\Support\Facades\Notification;
use Polar\Ecommerce\Events\OrderSucceeded;
use Polar\Ecommerce\Notifications\NewOrderNotification;

/** Queued by the notification. If it fails, the order goes on. */
class SendNewOrderNotification
{
    public function handle(OrderSucceeded $event): void
    {
        $emails = array_filter(array_map(trim(...), explode(',', (string) config('ecommerce.orders.email'))));

        if (! $emails) {
            return;
        }

        rescue(fn () => Notification::route('mail', $emails)
            ->notify(new NewOrderNotification($event->order)));
    }
}
