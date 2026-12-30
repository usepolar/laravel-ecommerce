<?php

use Illuminate\Support\Facades\Notification;
use Polar\Ecommerce\Enums\OrderStatus;

beforeEach(function () {
    Notification::fake();
    config(['ecommerce.webhook.secret' => 'whsec_test', 'ecommerce.webhook.tolerance' => 300]);

    $this->order = createOrder(createProduct(), OrderStatus::Draft);
});

/** The header that Stripe sends with the event of the order. */
function signature(int $secondsAgo = 0, string $secret = 'whsec_test'): array
{
    $time = time() - $secondsAgo;
    $payload = json_encode(stripeEvent(test()->order, 'succeeded'));

    return ['Stripe-Signature' => "t={$time},v1=".hash_hmac('sha256', "{$time}.{$payload}", $secret)];
}

it('accepts the events signed by Stripe', function () {
    sendWebhook($this->order, headers: signature())->assertOk();

    expect($this->order->refresh()->isPaid())->toBeTrue();
});

it('accepts the events that arrive a bit late', function () {
    sendWebhook($this->order, headers: signature(secondsAgo: 290))->assertOk();
});

it('refuses the events that are too old', function () {
    sendWebhook($this->order, headers: signature(secondsAgo: 301))->assertForbidden();

    expect($this->order->refresh()->isPaid())->toBeFalse();
});

it('refuses the events signed with another secret', function () {
    sendWebhook($this->order, headers: signature(secret: 'whsec_other'))->assertForbidden();

    expect($this->order->refresh()->isPaid())->toBeFalse();
});

it('refuses the events without a signature', function () {
    sendWebhook($this->order)->assertForbidden();

    expect($this->order->refresh()->isPaid())->toBeFalse();
});

it('needs the secret in the config, except in local', function () {
    config(['ecommerce.webhook.secret' => null]);
    $this->app['env'] = 'production';

    sendWebhook($this->order)->assertServerError();

    expect($this->order->refresh()->isPaid())->toBeFalse();
});
