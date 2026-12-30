<?php

use Polar\Ecommerce\Enums\OrderStatus;
use Polar\Ecommerce\Models\Order;

it('knows if it is paid, and if it can be shipped', function (OrderStatus $status, bool $isPaid, bool $isReadyForShipping) {
    expect(new Order(['status' => $status]))
        ->isPaid()->toBe($isPaid)
        ->isReadyForShipping()->toBe($isReadyForShipping);
})->with([
    [OrderStatus::Cart, false, false],
    [OrderStatus::Draft, false, false],
    [OrderStatus::Failed, false, false],
    [OrderStatus::Succeeded, true, true],
    [OrderStatus::Shipped, true, false],
    [OrderStatus::Refunded, true, false],
]);
