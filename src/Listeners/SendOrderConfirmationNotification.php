<?php

namespace Polar\Ecommerce\Listeners;

use Polar\Ecommerce\Events\OrderSucceeded;
use Polar\Ecommerce\Notifications\OrderConfirmationNotification;

/** Queued by the notification. If it fails, the order goes on. */
class SendOrderConfirmationNotification
{
    public function handle(OrderSucceeded $event): void
    {
        rescue(fn () => $event->order->customer->notify(new OrderConfirmationNotification($event->order)));
    }
}
