<?php

use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Polar\Ecommerce\Enums\OrderStatus;

beforeEach(function () {
    $this->travelTo('2026-06-15');
    Gate::define('manage-shop', fn ($user = null) => true);
});

it('is only for those who can manage the shop', function (string $name) {
    Gate::define('manage-shop', fn ($user = null) => false);

    Livewire::test("ecommerce.dashboard.{$name}")->assertForbidden();
})->with(['sales', 'sales-chart', 'orders-to-ship', 'best-sellers', 'low-stock']);

it('shows the sales, compared with the period before', function () {
    createOrder(createProduct(['price' => 4000]))->update(['paid_at' => '2026-06-10']);
    createOrder(createProduct(['price' => 2000]), OrderStatus::Shipped)->update(['paid_at' => '2026-05-01']);
    createOrder(createProduct(['price' => 9900]), OrderStatus::Draft);
    createOrder(createProduct(['price' => 9900]), OrderStatus::Refunded);

    Livewire::test('ecommerce.dashboard.sales')
        ->assertViewHas('toShip', 1)
        ->assertViewHas('month', ['total' => 4000, 'orders' => 1, 'average' => 4000, 'change' => 100])
        ->assertViewHas('year', ['total' => 6000, 'orders' => 2, 'average' => 3000, 'change' => null]);
});

it('adds the sales of each month, and of a year before', function (string $currency, array $amounts) {
    config(['ecommerce.currency' => $currency]);
    $this->travelTo('2026-01-31');
    $product = createProduct(['price' => 1500]);

    foreach (['2026-01-31', '2026-01-01', '2025-12-31', '2025-01-15', '2024-02-01', '2024-01-31'] as $date) {
        createOrder($product)->update(['paid_at' => $date]);
    }
    createOrder($product, OrderStatus::Refunded);

    // Without drawing it, which needs Flux Pro.
    $months = collect(Livewire::new('ecommerce.dashboard.sales-chart')->with()['months']);

    expect($months->pluck('month')->all())->toBe(['Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec', 'Jan'])
        ->and($months->pluck('current', 'month')->filter()->all())->toEqual(['Dec' => $amounts[0], 'Jan' => $amounts[1]])
        ->and($months->pluck('previous', 'month')->filter()->all())->toEqual(['Feb' => $amounts[0], 'Jan' => $amounts[0]]);
})->with([['EUR', [15, 30]], ['JPY', [1500, 3000]]]);

it('lists the orders to ship', function () {
    $order = createOrder(createProduct());
    $shipped = createOrder(createProduct(), OrderStatus::Shipped);

    Livewire::test('ecommerce.dashboard.orders-to-ship')
        ->assertSeeHtml('href="'.route('ecommerce.orders.show', $order).'"')
        ->assertDontSee($shipped->code);
});

it('lists the best sellers of the year, also the deleted ones', function () {
    $mug = createProduct(['name' => 'Mug']);
    $bowl = createProduct(['name' => 'Bowl']);
    createOrder($bowl);
    createOrder($mug);
    createOrder($mug);
    createOrder(createProduct(['name' => 'Old']))->update(['paid_at' => '2025-12-31']);
    createOrder(createProduct(['name' => 'Unpaid']), OrderStatus::Draft);
    $mug->delete();

    Livewire::test('ecommerce.dashboard.best-sellers')
        ->assertSeeInOrder(['Mug', '2 units', 'Bowl', '1 unit'])
        ->assertDontSee('Old')
        ->assertDontSee('Unpaid');
});

it('lists the products with low stock, and links to all of them', function () {
    createProduct(['name' => 'Unlimited', 'stock' => null]);
    createProduct(['name' => 'Plenty', 'stock' => 50]);
    createProduct(['name' => 'Sold out', 'stock' => 0]);
    collect(range(1, 6))->each(fn (int $stock) => createProduct(['name' => "Mug {$stock}", 'stock' => $stock]));

    Livewire::test('ecommerce.dashboard.low-stock', ['href' => '/admin/products'])
        ->assertSeeInOrder(['See all 7', 'Sold out', 'Out of stock', 'Mug 1', 'Mug 5'])
        ->assertDontSee(['Mug 6', 'Unlimited', 'Plenty']);

    Livewire::test('ecommerce.dashboard.low-stock')->assertDontSee('See all');
});
