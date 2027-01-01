<?php

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Polar\Ecommerce\Enums\OrderStatus;
use Polar\Ecommerce\Livewire\CheckoutReview;
use Polar\Ecommerce\Livewire\ShoppingCart;
use Polar\Ecommerce\Models\Order;
use Stripe\Exception\CardException;
use Stripe\PaymentIntent;
use Stripe\StripeClient;

beforeEach(function () {
    Notification::fake();
    $this->stripe = new StripeClient(config('ecommerce.secret'));

    $this->product = createProduct(['price' => 1800]);
    $this->cart = Livewire::test(ShoppingCart::class)->call('add', $this->product->id);
    submitShipping()->assertHasNoErrors();
    $this->order = Order::sole();
    $this->paymentId = $this->order->payment->stripe_id;
});

function paymentIntent(): PaymentIntent
{
    return test()->stripe->paymentIntents->retrieve(test()->paymentId);
}

/** Pays as the browser does, and sends the event with what Stripe answers. */
function payWith(string $card, string $event): void
{
    try {
        test()->stripe->paymentIntents->confirm(test()->paymentId, ['payment_method' => $card]);
    } catch (CardException) {
        // Declined.
    }

    test()->postJson(route('ecommerce.stripe-webhook'), [
        'object' => 'event',
        'type' => "payment_intent.{$event}",
        'data' => ['object' => paymentIntent()->toArray()],
    ])->assertOk();
}

it('starts the payment with the total of the order', function () {
    expect(paymentIntent())
        ->amount->toBe(1800)
        ->currency->toBe('eur')
        ->description->toBe("Order {$this->order->code}")
        ->status->toBe('requires_payment_method')
        ->and($this->order->status)->toBe(OrderStatus::Draft)
        ->and($this->order->customer->email)->toBe('merce@example.com')
        ->and($this->order->payment->amount)->toBe(1800);
});

it('has the order and the customer in the metadata of the payment', function () {
    $metadata = ['order_id' => (string) $this->order->id, 'code' => $this->order->code];

    expect(paymentIntent()->metadata->toArray())->toEqual([...$metadata, 'email' => 'merce@example.com']);

    // The customer corrects the email, and then changes the cart.
    submitShipping(['email' => 'altre@example.com'])->assertHasNoErrors();
    $this->cart->call('increment', $this->product->id);

    expect(paymentIntent()->metadata->toArray())->toEqual([...$metadata, 'email' => 'altre@example.com']);
});

it('starts the payment in the currency of the config', function () {
    config(['ecommerce.currency' => 'GBP']);
    $order = createCart($this->product);

    submitShipping()->assertHasNoErrors();

    $this->paymentId = $order->payment->stripe_id;
    expect(paymentIntent()->currency)->toBe('gbp');
});

it('says that the total is below the minimum of Stripe', function (int $price) {
    createCart(createProduct(['price' => $price]));

    submitShipping()->assertReturned(null)->assertSee('below the minimum');
})->with([0, 30]);

it('keeps the same payment when the customer goes back', function () {
    submitShipping()->assertHasNoErrors()->assertReturned(paymentIntent()->client_secret);

    expect($this->order->payment()->count())->toBe(1);
});

it('changes the payment with the cart', function () {
    $this->cart->call('increment', $this->product->id);

    expect(paymentIntent()->amount)->toBe(3600)
        ->and($this->order->refresh()->payment->amount)->toBe(3600);
});

it('changes the payment with the price of the product', function () {
    $this->product->update(['price' => 2000]);

    Livewire::test(CheckoutReview::class, ['order' => $this->order])->call('confirm');

    expect(paymentIntent()->amount)->toBe(2000);
});

it('cancels the payment when the cart is emptied', function () {
    $this->cart->call('remove', $this->product->id);

    expect(paymentIntent()->status)->toBe('canceled')
        ->and($this->order->payment()->exists())->toBeFalse();
});

it('starts another payment if Stripe cancelled it or does not know it', function (Closure $break) {
    $break($this);

    submitShipping()->assertHasNoErrors();

    $payment = $this->order->payment()->sole();
    expect($payment->stripe_id)->not->toBe($this->paymentId);

    $this->paymentId = $payment->stripe_id;
    expect(paymentIntent())->status->toBe('requires_payment_method')->amount->toBe(1800);
})->with($gone = [
    'cancelled' => [fn ($test) => $test->stripe->paymentIntents->cancel($test->paymentId)],
    'unknown' => [fn ($test) => $test->order->payment->update(['stripe_id' => 'pi_unknown'])],
]);

it('changes the cart if Stripe cancelled the payment or does not know it', function (Closure $break, string $action, int $total) {
    $break($this);

    $this->cart->call($action, $this->product->id)->assertHasNoErrors();

    expect($this->order->refresh()->total)->toBe($total)
        ->and($this->order->payment()->exists())->toBeFalse();
})->with($gone)->with([['increment', 3600], ['remove', 0]]);

it('does not replace a payment that is already paid', function () {
    $this->stripe->paymentIntents->confirm($this->paymentId, ['payment_method' => 'pm_card_visa']);

    submitShipping()->assertReturned(null)->assertHasErrors('payment');

    expect($this->order->payment()->sole()->stripe_id)->toBe($this->paymentId);
});

it('marks the order as failed, and completes it with another card', function () {
    payWith('pm_card_visa_chargeDeclined', 'payment_failed');

    expect($this->order->refresh()->status)->toBe(OrderStatus::Failed)
        ->and($this->order->payment)->card_last_four->toBe('0002')->stripe_error_message->toBe('Your card was declined.');

    payWith('pm_card_mastercard', 'succeeded');

    expect($this->order->refresh()->status)->toBe(OrderStatus::Succeeded)
        ->and($this->order->payment)->status->toBe('succeeded')
        ->card_brand->toBe('mastercard')
        ->card_last_four->toBe('4444')
        ->stripe_error_message->toBeNull();
});

it('does not let an order with a payment be deleted', function () {
    $order = createOrder(createProduct());

    expect(fn () => $order->delete())->toThrow(QueryException::class);
});
