<?php

use Livewire\Livewire;
use Polar\Ecommerce\Cart;
use Polar\Ecommerce\Enums\OrderStatus;
use Polar\Ecommerce\Livewire\CheckoutReview;
use Polar\Ecommerce\Livewire\CheckoutShipping;
use Polar\Ecommerce\Livewire\ShoppingCart;
use Polar\Ecommerce\Models\Order;

// The page

it('opens only with products in the cart', function () {
    $this->get(route('ecommerce.checkout'))->assertRedirect(url('/'));

    $order = createCart(createProduct(), OrderStatus::Cart);

    $this->get(route('ecommerce.checkout'))->assertOk()
        ->assertSee('Tassa')
        ->assertSee('Free')
        ->assertSee($order->code);
});

it('has the components that the script of the payment looks for', function () {
    createCart(createProduct());

    $page = html_entity_decode($this->get(route('ecommerce.checkout'))->getContent());
    preg_match_all("/component\('(.+?)'\)/", $page, $names);

    expect($names[1])->toHaveCount(2)
        ->each(fn ($name) => expect($page)->toContain('"name":"'.$name->value.'"'));
});

it('shows the contact email, if there is one', function () {
    createCart(createProduct());

    config(['ecommerce.contact_email' => 'help@example.com']);
    $this->get(route('ecommerce.checkout'))->assertSee('mailto:help@example.com', false);

    config(['ecommerce.contact_email' => null]);
    $this->get(route('ecommerce.checkout'))->assertDontSee('mailto:', false);
});

it('links to the legal pages, if there are any', function () {
    createCart(createProduct());

    $this->get(route('ecommerce.checkout'))->assertDontSee('Privacy policy')->assertDontSee('conditions of sale');

    config(['ecommerce.checkout.privacy_url' => '/privacy', 'ecommerce.checkout.terms_url' => 'https://example.com/terms']);

    $this->get(route('ecommerce.checkout'))
        ->assertSee('href="'.url('/privacy').'"', false)
        ->assertSee('href="https://example.com/terms"', false);
});

it('tells Stripe the language of the page, or the one to use instead', function (string $locale, string $stripeLocale) {
    config(['ecommerce.stripe_fallback_locales' => ['ca' => 'es']]);
    createCart(createProduct());
    app()->setLocale($locale);

    $this->get(route('ecommerce.checkout'))->assertSee("locale: '{$stripeLocale}'", false);
})->with([['ca', 'es'], ['fr', 'fr']]);

// The form

it('validates the shipping data', function () {
    Livewire::test(CheckoutShipping::class)
        ->set('email', 'no-es-un-correu')
        ->call('submit')
        ->assertHasErrors(['email', 'name', 'address_line_1', 'zip', 'city', 'state', 'phone'])
        ->set('name', 'Mercè Rodoreda')
        ->call('submit')
        ->assertHasNoErrors('name')
        ->assertHasErrors('email');
});

it('ties each error to its field', function () {
    $error = 'aria-invalid="true" aria-describedby="name-error"';

    Livewire::test(CheckoutShipping::class)
        ->assertDontSeeHtml($error)
        ->call('submit')
        ->assertSeeHtml($error)
        ->assertSeeHtml('<p id="name-error" role="alert"');
});

it('refuses shipping data that is too long', function () {
    $fields = ['name', 'address_line_1', 'address_line_2', 'zip', 'city', 'state', 'phone'];

    submitShipping(array_fill_keys($fields, str_repeat('a', 256)))
        ->assertHasErrors(array_fill_keys($fields, 'max'));
});

it('saves the shipping data in a single line', function () {
    $order = createCart(createProduct());

    submitShipping(['name' => "Evil\n\n# Evil", 'address_line_1' => "Evil\r\n\r\n# Evil"])->assertHasNoErrors();

    expect($order->customer->refresh()->name)->toBe('Evil # Evil')
        ->and($order->shippingAddress->refresh()->address_line_1)->toBe('Evil # Evil');
});

it('does not show the shipping data to whoever opens the cart later', function () {
    $order = createCart(createProduct());
    $data = shippingData(['country' => 'PT']);
    submitShipping($data)->assertHasNoErrors();

    expect($order->refresh()->status)->toBe(OrderStatus::Draft)
        ->and($order->customer->email)->toBe($data['email']);

    $page = $this->get(route('ecommerce.checkout'))->assertOk();

    foreach (['email', 'name', 'address_line_1', 'zip', 'phone'] as $field) {
        $page->assertDontSee($data[$field]);
    }

    $checkout = Livewire::test(CheckoutShipping::class);

    foreach (array_keys($data) as $field) {
        $checkout->assertSet($field, null);
    }
});

it('does not keep the shipping data in the session', function () {
    createCart(createProduct());

    submitShipping(['email' => 'no-es-un-correu'])->assertHasErrors('email');
    submitShipping()->assertHasNoErrors();

    expect(json_encode(session()->all()))->not->toContain('Rodoreda')->not->toContain('no-es-un-correu');
});

it('ships to all the countries by default', function () {
    Livewire::test(CheckoutShipping::class)
        ->assertSetStrict('country', '')
        ->assertSee('Spain')
        ->assertSee('Japan');
});

it('ships only to the countries of the config', function () {
    config(['ecommerce.countries' => ['FR', 'PT']]);

    Livewire::test(CheckoutShipping::class)
        ->assertSet('country', null)
        ->assertSee('France')
        ->assertSee('Portugal')
        ->assertDontSee('Spain');

    submitShipping(['country' => 'ES'])->assertHasErrors('country');
    submitShipping(['country' => 'PT'])->assertHasNoErrors('country');
});

it('does not ask for the country if there is only one', function () {
    config(['ecommerce.countries' => ['FR']]);

    Livewire::test(CheckoutShipping::class)
        ->assertSet('country', 'FR')
        ->assertSeeHtml('value="France"')
        ->assertDontSeeHtml('<select');

    submitShipping(['country' => 'ES'])->assertHasErrors('country');
});

// The payment

it('accepts the address of a wallet', function () {
    $order = createCart(createProduct());

    // Ireland, for example: without state or, sometimes, postal code.
    $address = shippingData(['address_line_2' => 'Flat 2', 'zip' => '', 'city' => 'Galway', 'state' => '', 'country' => 'IE', 'phone' => null]);

    Livewire::test(CheckoutShipping::class)->call('express', $address)->assertHasNoErrors();

    expect($order->shippingAddress->refresh())->address_line_2->toBe('Flat 2')->city->toBe('Galway')->country->toBe('IE');

    // If that payment fails, the form sends its own address.
    submitShipping()->assertHasNoErrors();

    expect($order->shippingAddress->refresh())->city->toBe('Barcelona')->address_line_2->toBeEmpty();
});

it('accepts the address of a wallet without a city', function () {
    $order = createCart(createProduct());

    Livewire::test(CheckoutShipping::class)
        ->call('express', shippingData(['zip' => '018956', 'city' => null, 'state' => null, 'country' => 'SG']))
        ->assertHasNoErrors();

    expect($order->shippingAddress->refresh())->city->toBeEmpty()->country->toBe('SG');
});

it('refuses the address of a wallet in a country without shipping', function () {
    config(['ecommerce.countries' => ['ES']]);
    createCart(createProduct());

    Livewire::test(CheckoutShipping::class)
        ->call('express', shippingData(['country' => 'IE']))
        ->assertHasErrors('country')
        ->assertHasNoErrors('payment');

    // The wallet already shows only the other ones.
    $this->get(route('ecommerce.checkout'))->assertSee('allowedShippingCountries', false);
});

it('shows the prices in the currency of the config', function (string $currency, string $price) {
    config(['ecommerce.currency' => $currency]);

    Livewire::test(ShoppingCart::class)->call('add', createProduct(['price' => 1800])->id)->assertSee($price);

    $this->get(route('ecommerce.checkout'))->assertSee("currency: '".strtolower($currency)."'", false);
})->with([
    'euro' => ['EUR', '€18.00'],
    'pound, in lowercase' => ['gbp', '£18.00'],
    'yen, without cents' => ['JPY', '¥1,800'],
]);

it('says that something went wrong if Stripe fails', function () {
    config(['ecommerce.secret' => 'sk_test_wrong']);
    createCart(createProduct());

    submitShipping()->assertSee('Something went wrong')->assertReturned(null);
});

it('sends the customer home if there is no cart to pay', function () {
    submitShipping()->assertRedirect(url('/'));

    expect(Order::count())->toBe(0);
});

it('does not open for a paid order', function () {
    $order = createCart(createProduct(), OrderStatus::Succeeded);

    $this->get(route('ecommerce.checkout'))->assertRedirect(url('/'));
    submitShipping(['email' => 'altre@example.com'])->assertRedirect(url('/'));

    expect($order->refresh()->customer->email)->toBe('merce@example.com');
});

it('does not start the payment of an order that has just been paid', function () {
    createCart(createProduct());
    Order::retrieved(fn (Order $order) => Order::whereKey($order)->update(['status' => OrderStatus::Succeeded]));

    submitShipping()->assertRedirect(url('/'));
});

// The review, before paying

it('asks to review the order if the cart changes', function () {
    $order = createOrder($product = createProduct(['price' => 1800]), OrderStatus::Cart);

    $review = Livewire::test(CheckoutReview::class, ['order' => $order])
        ->call('confirm')
        ->assertReturned(true)
        ->assertDontSee('Your cart has changed');

    (new Cart(Order::sole()))->add($product);

    $review->call('confirm')
        ->assertReturned(false)
        ->assertSee('Your cart has changed')
        ->assertDispatched('total-updated', pay: 'Pay '.format_price(3600), amount: 3600)
        ->call('confirm')
        ->assertReturned(true);
});

it('asks to review the order if a product is replaced by another with the same price', function () {
    $order = createOrder($product = createProduct(['price' => 1800]), OrderStatus::Cart);
    $review = Livewire::test(CheckoutReview::class, ['order' => $order]);

    $cart = new Cart(Order::sole());
    $cart->add(createProduct(['name' => 'Plat', 'price' => 1800]));
    $cart->remove($product);

    $review->call('confirm')
        ->assertReturned(false)
        ->assertSee('Your cart has changed')
        ->assertSee('Plat')
        ->call('confirm')
        ->assertReturned(true);
});

it('asks to review the order if a product changes', function (array $change, int $total) {
    $order = createOrder($product = createProduct(['price' => 1800, 'stock' => 3]), OrderStatus::Cart);
    (new Cart($order))->add($product, 2);
    $review = Livewire::test(CheckoutReview::class, ['order' => $order])->assertSee(format_price(5400));

    $product->update($change);

    $review->call('confirm')
        ->assertReturned(false)
        ->assertSee('Your cart has changed')
        ->assertSee(format_price($total));

    expect($order->refresh()->total)->toBe($total);
})->with([
    'less stock' => [['stock' => 1], 1800],
    'higher price' => [['price' => 2000], 6000],
    'lower price' => [['price' => 1000], 3000],
]);

it('sends the customer home if there is nothing left to pay', function () {
    $order = createOrder($product = createProduct(), OrderStatus::Cart);
    $review = Livewire::test(CheckoutReview::class, ['order' => $order]);

    $product->update(['public' => false]);

    $review->call('confirm')->assertReturned(false)->assertRedirect(url('/'));
});

it('does not pay again, nor change, an order that is already paid', function () {
    $order = createOrder($product = createProduct(['price' => 1800]), OrderStatus::Cart);
    $review = Livewire::test(CheckoutReview::class, ['order' => $order]);

    $order->update(['status' => OrderStatus::Succeeded]);
    $product->update(['price' => 5000]);

    $review->call('confirm')->assertReturned(false)->assertRedirect(url('/'));

    expect($order->refresh()->total)->toBe(1800);
});
