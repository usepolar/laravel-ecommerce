<?php

use Polar\Ecommerce\Enums\OrderStatus;
use Polar\Ecommerce\Tests\Product;

it('finds the products to replace, with low stock or none', function () {
    config(['ecommerce.low_stock_threshold' => 5]);

    createProduct(['stock' => 6]);
    $low = createProduct(['stock' => 5]);
    $none = createProduct(['stock' => 0]);
    createProduct(['stock' => null]);

    expect(Product::lowStock()->pluck('id')->all())->toBe([$low->id, $none->id]);
});

it('knows the orders where it was sold', function () {
    $product = createProduct();
    $paid = createOrder($product, OrderStatus::Succeeded);
    $shipped = createOrder($product, OrderStatus::Shipped);
    createOrder($product, OrderStatus::Refunded);
    createOrder($product, OrderStatus::Draft);

    expect($product->orders()->successful()->pluck('orders.id')->all())->toBe([$paid->id, $shipped->id]);
});
