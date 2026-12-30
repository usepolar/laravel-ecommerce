<?php

use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Polar\Ecommerce\Enums\OrderStatus;
use Polar\Ecommerce\Models\Order;
use Polar\Ecommerce\Notifications\NewOrderNotification;
use Polar\Ecommerce\Notifications\OrderShippedNotification;

beforeEach(function () {
    Notification::fake();
    $this->order = createOrder(createProduct());
    $this->url = URL::signedRoute('ecommerce.orders.ship', $this->order);
});

it('links from the email of a new order, and opening it changes nothing', function () {
    $email = (string) (new NewOrderNotification($this->order))->toMail($this->order->customer)->render();
    expect(html_entity_decode($email))->toContain('"'.$this->url.'"');

    $this->get($this->url)->assertOk()->assertSee(['Mark as shipped', 'Tassa', 'Carrer Gran 1'])->assertHeader('X-Robots-Tag', 'noindex');

    expect($this->order->refresh()->status)->toBe(OrderStatus::Succeeded);
    Notification::assertNothingSent();
});

it('ships the order and emails the customer once', function () {
    $this->post($this->url, ['tracking_number' => 'ABC123'])->assertRedirect($this->url);
    $this->post($this->url, ['tracking_number' => 'OTHER'])->assertRedirect($this->url);

    expect($this->order->refresh())->status->toBe(OrderStatus::Shipped)->tracking_number->toBe('ABC123');
    Notification::assertSentToTimes($this->order->customer, OrderShippedNotification::class, 1);
    $this->get($this->url)->assertSee(['This order is marked as shipped.', 'ABC123'])->assertDontSee(['Mark as shipped', 'Carrer Gran 1']);
});

it('ships without a tracking number, and not with one that is too long', function () {
    $this->from($this->url)->post($this->url, ['tracking_number' => str_repeat('A', 192)])->assertRedirect($this->url)->assertSessionHasErrors('tracking_number');
    expect($this->order->refresh()->status)->toBe(OrderStatus::Succeeded);

    $this->post($this->url);
    expect($this->order->refresh())->status->toBe(OrderStatus::Shipped)->tracking_number->toBeNull();
});

it('emails once if the button is pressed twice at the same time', function () {
    $same = Order::find($this->order->id);

    expect($this->order->markAsShipped())->toBeTrue()->and($same->markAsShipped())->toBeFalse();
    Notification::assertSentToTimes($this->order->customer, OrderShippedNotification::class, 1);
});

it('does not ship an order that is not paid, or refunded', function (OrderStatus $status, string $text) {
    $this->order->update(['status' => $status]);

    $this->get($this->url)->assertSee($text)->assertDontSee('Mark as shipped');
    $this->post($this->url)->assertRedirect($this->url);

    expect($this->order->refresh()->status)->toBe($status);
    Notification::assertNothingSent();
})->with([
    [OrderStatus::Draft, 'This order is not paid.'],
    [OrderStatus::Refunded, 'This order is refunded.'],
]);

it('needs the signature, also to find out if an order exists', function (string $method) {
    $this->{$method}(route('ecommerce.orders.ship', $this->order))->assertForbidden();
    $this->{$method}(route('ecommerce.orders.ship', 999))->assertForbidden();
    $this->{$method}(str_replace("/{$this->order->id}/", '/999/', $this->url))->assertForbidden();

    expect($this->order->refresh()->status)->toBe(OrderStatus::Succeeded);
})->with(['get', 'post']);
