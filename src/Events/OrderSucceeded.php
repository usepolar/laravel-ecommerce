<?php

namespace Polar\Ecommerce\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Polar\Ecommerce\Models\Order;

class OrderSucceeded
{
    use Dispatchable, SerializesModels;

    public function __construct(public Order $order) {}
}
