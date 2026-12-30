<?php

use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Support\Facades\Notification;
use Polar\Ecommerce\Enums\OrderStatus;
use Polar\Ecommerce\Notifications\NewOrderNotification;
use Polar\Ecommerce\Notifications\OrderConfirmationNotification;
use Polar\Ecommerce\Tests\Product;
use Stripe\Exception\InvalidRequestException;

beforeEach(function () {
    Notification::fake();
});

// The payment succeeds

it('completes the order only once, even if Stripe repeats the event', function () {
    $order = createOrder($product = createProduct(['stock' => 10]), OrderStatus::Draft);

    sendWebhook($order)->assertOk();
    sendWebhook($order)->assertOk();

    expect($order->refresh()->status)->toBe(OrderStatus::Succeeded)
        ->and($product->refresh()->stock)->toBe(9);
    Notification::assertSentToTimes($order->customer, OrderConfirmationNotification::class, 1);
    Notification::assertSentOnDemandTimes(NewOrderNotification::class, 1);
});

it('saves when the order was paid, not when the cart was started', function () {
    $this->travelTo('2026-12-31 23:50');
    $order = createOrder(createProduct(), OrderStatus::Draft);

    $this->travelTo('2027-01-01 00:10');
    sendWebhook($order)->assertOk();

    $this->travelTo('2027-01-02');
    sendWebhook($order)->assertOk();

    expect($order->refresh()->paid_at->toDateTimeString())->toBe('2027-01-01 00:10:00')
        ->and($order->date())->toEqual($order->paid_at);
});

it('does not change a shipped order if Stripe repeats the event', function () {
    $order = createOrder(createProduct(), OrderStatus::Shipped);

    sendWebhook($order)->assertOk();

    expect($order->refresh()->status)->toBe(OrderStatus::Shipped);
    Notification::assertNothingSent();
});

it('completes the order when Stripe tries again, if the stock could not be reduced', function () {
    $order = createOrder($product = createProduct(['stock' => 10]), OrderStatus::Draft);
    $fails = true;
    Product::saving(function () use (&$fails): void {
        throw_if($fails, 'The stock failed.');
    });

    sendWebhook($order)->assertServerError();
    expect($order->refresh()->isPaid())->toBeFalse();

    $fails = false;
    sendWebhook($order)->assertOk();

    expect($order->refresh()->isPaid())->toBeTrue()
        ->and($product->refresh()->stock)->toBe(9);
    Notification::assertSentToTimes($order->customer, OrderConfirmationNotification::class, 1);
});

it('completes the order before asking Stripe for the card, and even if it fails', function () {
    $order = createOrder(createProduct(), OrderStatus::Draft);
    $wasPaid = false;
    app(ExceptionHandler::class)->reportable(function (InvalidRequestException $exception) use ($order, &$wasPaid): void {
        $wasPaid = $order->fresh()->isPaid();
    });

    sendWebhook($order)->assertOk();

    expect($wasPaid)->toBeTrue()
        ->and($order->refresh()->isPaid())->toBeTrue();
});

it('completes the order if a product is hidden or deleted after paying', function (Closure $remove, ?int $stock) {
    $order = createOrder($product = createProduct(['stock' => 10]), OrderStatus::Draft);
    $remove($product);

    sendWebhook($order)->assertOk();

    expect($order->refresh())->status->toBe(OrderStatus::Succeeded)->items->toHaveCount(1)
        ->and(Product::withoutGlobalScopes()->first()?->stock)->toBe($stock);
})->with([
    'hidden' => [fn ($product) => $product->update(['public' => false]), 9],
    'deleted' => [fn ($product) => $product->delete(), null],
]);

it('keeps the unlimited stock', function () {
    $order = createOrder($product = createProduct(['stock' => null]), OrderStatus::Draft);

    sendWebhook($order)->assertOk();

    expect($product->refresh()->stock)->toBeNull();
});

it('leaves the stock at 0 when more units are sold than there are', function () {
    $product = createProduct(['stock' => 1]);
    $orders = [createOrder($product, OrderStatus::Draft), createOrder($product, OrderStatus::Draft)];

    foreach ($orders as $order) {
        sendWebhook($order)->assertOk();
    }

    expect($product->refresh()->stock)->toBe(0);
});

// The payment fails

it('marks the order as failed, with the reason', function () {
    $order = createOrder(createProduct(), OrderStatus::Draft);

    sendWebhook($order, 'payment_failed')->assertOk();

    expect($order->refresh()->status)->toBe(OrderStatus::Failed)
        ->and($order->payment)->card_last_four->toBe('9995')->stripe_error_message->toBe('Your card has insufficient funds.');
});

it('completes the order if the payment fails first and then succeeds', function () {
    $order = createOrder(createProduct(), OrderStatus::Draft);

    sendWebhook($order, 'payment_failed')->assertOk();
    sendWebhook($order, 'succeeded')->assertOk();

    expect($order->refresh()->status)->toBe(OrderStatus::Succeeded)
        ->and($order->payment->stripe_error_message)->toBeNull();
});

it('ignores a failure that arrives after the payment', function (OrderStatus $status) {
    $order = createOrder(createProduct(), $status);

    sendWebhook($order, 'payment_failed')->assertOk();

    expect($order->refresh()->status)->toBe($status)
        ->and($order->payment->stripe_error_message)->toBeNull();
})->with([OrderStatus::Succeeded, OrderStatus::Shipped]);

// The other events

it('accepts the events that it does not use', function () {
    $order = createOrder(createProduct(), OrderStatus::Draft);

    sendWebhook($order, 'created')->assertOk();

    expect($order->refresh()->status)->toBe(OrderStatus::Draft);
});

it('accepts the payments that are not of the shop', function () {
    $order = createOrder(createProduct(), OrderStatus::Draft);
    $order->payment->stripe_id = 'pi_other';

    sendWebhook($order, 'succeeded')->assertOk();
    sendWebhook($order, 'payment_failed')->assertOk();

    expect($order->refresh()->status)->toBe(OrderStatus::Draft);
});
