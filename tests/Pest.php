<?php

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Testing\TestResponse;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Polar\Ecommerce\Cart;
use Polar\Ecommerce\Enums\OrderStatus;
use Polar\Ecommerce\Livewire\CheckoutShipping;
use Polar\Ecommerce\Models\Address;
use Polar\Ecommerce\Models\Customer;
use Polar\Ecommerce\Models\Order;
use Polar\Ecommerce\Tests\Feature\FeatureTestCase;
use Polar\Ecommerce\Tests\Product;
use Polar\Ecommerce\Tests\TestCase;

pest()->extend(TestCase::class)->in('Unit');
pest()->extend(FeatureTestCase::class)->in('Feature');

function createProduct(array $attributes = []): Product
{
    return Product::create(['name' => 'Tassa', 'price' => 1800, 'stock' => 10, ...$attributes]);
}

/** An order for one unit. The payment is only here, not in Stripe. */
function createOrder(Product $product, OrderStatus $status = OrderStatus::Succeeded): Order
{
    $data = shippingData();

    $order = new Order;
    $order->customer()->associate(Customer::create(['name' => $data['name'], 'email' => $data['email'], 'locale' => 'ca']));
    $order->shippingAddress()->associate(Address::create(Arr::except($data, 'email')));
    $order->save();
    (new Cart($order))->add($product);

    if ($status !== OrderStatus::Cart) {
        $order->payment()->create(['stripe_id' => 'pi_'.$order->code, 'amount' => $order->total, 'status' => 'requires_payment_method']);
    }

    $order->update(['status' => $status, 'paid_at' => in_array($status, OrderStatus::paid(), true) ? now() : null]);

    return $order;
}

/** The order that the customer is buying now. */
function createCart(Product $product, OrderStatus $status = OrderStatus::Cart): Order
{
    $order = createOrder($product, $status);

    Cookie::queue(Cart::COOKIE, (string) $order->id);

    return $order;
}

/** What the customer writes in the checkout. */
function shippingData(array $changes = []): array
{
    return [
        'email' => 'merce@example.com',
        'name' => 'Mercè Rodoreda',
        'address_line_1' => 'Carrer Gran 1',
        'zip' => '08012',
        'city' => 'Barcelona',
        'state' => 'Barcelona',
        'country' => 'ES',
        'phone' => '600000000',
        ...$changes,
    ];
}

function submitShipping(array $changes = []): Testable
{
    return Livewire::test(CheckoutShipping::class)->set(shippingData($changes))->call('submit');
}

/** What Stripe sends when a payment is succeeded or payment_failed. */
function stripeEvent(Order $order, string $event): array
{
    $result = $event === 'succeeded'
        ? ['status' => 'succeeded', 'payment_method' => 'pm_1']
        : ['status' => 'requires_payment_method', 'last_payment_error' => [
            'message' => 'Your card has insufficient funds.',
            'payment_method' => ['card' => ['brand' => 'visa', 'last4' => '9995']],
        ]];

    return ['id' => 'evt_1', 'object' => 'event', 'type' => "payment_intent.{$event}", 'data' => [
        'object' => ['id' => $order->payment->stripe_id, 'object' => 'payment_intent', ...$result],
    ]];
}

function sendWebhook(Order $order, string $event = 'succeeded', array $headers = []): TestResponse
{
    return test()->postJson(route('ecommerce.stripe-webhook'), stripeEvent($order, $event), $headers);
}
