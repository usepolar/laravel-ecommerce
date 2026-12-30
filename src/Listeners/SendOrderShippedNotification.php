<?php

namespace Polar\Ecommerce\Listeners;

use Polar\Ecommerce\Events\OrderShipped;
use Polar\Ecommerce\Notifications\OrderShippedNotification;

/** Queued by the notification. If it fails, the order goes on. */
class SendOrderShippedNotification
{
    public function handle(OrderShipped $event): void
    {
        rescue(fn () => $event->order->customer->notify(new OrderShippedNotification($event->order)));
    }
}
