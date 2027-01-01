<?php

use Illuminate\Support\Facades\Cookie;
use Livewire\Livewire;
use Polar\Ecommerce\Cart;
use Polar\Ecommerce\Enums\OrderStatus;
use Polar\Ecommerce\Livewire\CheckoutReview;
use Polar\Ecommerce\Livewire\ShoppingCart;
use Polar\Ecommerce\Models\Order;
use Polar\Ecommerce\Models\OrderItem;
use Stripe\Exception\AuthenticationException;

it('has the components that the README says', function () {
    $this->blade('<x-ecommerce::cart />')->assertSeeLivewire(ShoppingCart::class);
    $this->blade('<x-ecommerce::cart-button />')->assertSee('toggle-cart');
    $this->blade('<x-ecommerce::add-to-cart :product="$product" />', ['product' => createProduct()])->assertSee('Add to cart');
});

it('adds, changes and removes products', function () {
    $product = createProduct(['price' => 1800]);

    $cart = Livewire::test(ShoppingCart::class)
        ->call('add', $product->id)
        ->assertDispatched('update-cart-count', count: 1)
        ->call('increment', $product->id)
        ->assertDispatched('update-cart-count', count: 2)
        ->assertSee('Tassa');

    $order = Order::sole();
    expect($order)->status->toBe(OrderStatus::Cart)->total->toBe(3600)
        ->and(Cart::current()->order->id)->toBe($order->id);

    $cart->call('decrement', $product->id)
        ->assertDispatched('update-cart-count', count: 1)
        ->call('remove', $product->id)
        ->assertDontSee('Tassa');

    expect($order->refresh()->total)->toBe(0);
});

it('cannot lower the quantity of a product when there is only one', function () {
    $product = createProduct();

    Livewire::test(ShoppingCart::class)
        ->call('add', $product->id)
        ->assertSeeHtml('aria-disabled="true"')
        ->call('decrement', $product->id)
        ->assertSee('Tassa')
        ->call('increment', $product->id)
        ->assertDontSeeHtml('aria-disabled="true"');
});

it('has a maximum of units, also with unlimited stock', function () {
    $product = createProduct(['stock' => null]);

    Livewire::test(ShoppingCart::class)
        ->call('add', $product->id, 999)
        ->assertHasNoErrors()
        ->call('increment', $product->id)
        ->assertSee('You can buy up to 999 units of Tassa.')
        ->call('add', $product->id, 3_000_000)
        ->assertHasErrors('cart');

    expect(Order::sole()->items->sole()->quantity)->toBe(999);
});

it('can lower a cart from before the maximum', function () {
    $product = createProduct(['stock' => null]);
    $cart = Livewire::test(ShoppingCart::class)->call('add', $product->id);
    OrderItem::where('product_id', $product->id)->update(['quantity' => 1200, 'total' => 1200 * $product->price]);

    $cart->call('decrement', $product->id)->assertHasNoErrors();
    expect(Order::sole()->items->sole()->quantity)->toBe(1199);

    $cart->call('increment', $product->id)->assertHasErrors('cart');
});

it('says the product of each button', function () {
    Livewire::test(ShoppingCart::class)
        ->call('add', createProduct()->id)
        ->assertSeeHtml('aria-label="Remove Tassa"')
        ->assertSeeHtml('aria-label="Increment quantity of Tassa"')
        ->assertSeeHtml('aria-label="Decrement quantity of Tassa"');
});

it('has a button that works with an apostrophe in its name', function () {
    app('translator')->addLines(['*.Shopping Cart' => "Panier d'achat"], app()->getLocale());

    $this->blade('<x-ecommerce::cart-button />')->assertSee("'Panier d\\u0027achat'", false);
});

it('does not save an empty order when taking a product out of a new cart', function () {
    Livewire::test(ShoppingCart::class)->call('decrement', createProduct()->id)->assertOk();

    expect(Order::count())->toBe(0);
});

it('shows the image of a product only if it has one', function () {
    $product = createProduct();
    $cart = Livewire::test(ShoppingCart::class)->call('add', $product->id)->assertDontSeeHtml('<img');

    $product->update(['thumbnail_url' => 'tassa.jpg']);

    $cart->call('$refresh')->assertSeeHtml('src="tassa.jpg"');
});

it('shows the new name of a product', function () {
    $product = createProduct();
    $cart = Livewire::test(ShoppingCart::class)->call('add', $product->id)->assertSee('Tassa');

    $product->update(['name' => 'Got']);

    $cart->call('$refresh')->assertSee('Got')->assertDontSee('Tassa');
});

it('says that there is not enough stock', function () {
    $product = createProduct(['stock' => 2]);

    Livewire::test(ShoppingCart::class)
        ->call('add', $product->id, 3)
        ->assertSee('Only 2 left of Tassa.')
        ->call('add', $product->id, 2)
        ->assertDontSee('Only 2 left')
        ->call('increment', $product->id)
        ->assertSee('Only 2 left of Tassa.');

    expect(Order::sole()->items->sole()->quantity)->toBe(2);
});

it('says that a product is sold out', function () {
    Livewire::test(ShoppingCart::class)
        ->call('add', createProduct(['stock' => 0])->id)
        ->assertSee('Tassa is no longer available.');
});

it('does not fail with a product hidden while the cart is open', function () {
    $product = createProduct();
    $cart = Livewire::test(ShoppingCart::class)->call('add', $product->id);

    $product->update(['public' => false]);

    $cart->call('remove', $product->id)
        ->assertDontSee('Tassa')
        ->call('add', $product->id)
        ->assertSee('This product is no longer available.');
});

it('takes out the products that are no longer for sale', function (Closure $remove) {
    $order = createCart($product = createProduct(['price' => 1800]));
    (new Cart($order))->add(createProduct(['name' => 'Plat', 'price' => 1000]));

    $remove($product);

    Livewire::test(ShoppingCart::class)
        ->assertSee('Plat')
        ->assertDontSee('Tassa')
        ->assertSee(format_price(1000));

    expect($order->refresh())->total->toBe(1000)
        ->and(OrderItem::pluck('name')->all())->toBe(['Plat']);
})->with([
    'hidden' => [fn ($product) => $product->update(['public' => false])],
    'deleted' => [fn ($product) => $product->delete()],
    'sold out' => [fn ($product) => $product->update(['stock' => 0])],
]);

it('corrects a total that is not the sum of the products', function () {
    $order = createCart(createProduct(['price' => 1800]));
    $order->update(['items_total' => 100, 'total' => 100]);

    expect(Cart::current()->order->total)->toBe(1800);
});

it('keeps a product added in another tab at the same time', function () {
    $order = createOrder($product = createProduct(['price' => 1800]), OrderStatus::Cart);
    $other = createProduct(['name' => 'Plat', 'price' => 500]);
    $product->update(['price' => 2000]);

    // When the order is locked, the other tab has just finished.
    $added = false;
    Order::retrieved(function () use ($order, $other, &$added): void {
        if (! $added) {
            $added = OrderItem::insert(OrderItem::attributesFor($order, $other, 1));
        }
    });

    (new Cart($order))->refresh();

    expect($order->total)->toBe(2500)
        ->and($order->items->pluck('name')->all())->toEqualCanonicalizing(['Tassa', 'Plat']);
});

it('does not change if Stripe refuses to change the payment', function () {
    config(['ecommerce.secret' => 'sk_test_wrong']);
    $order = createOrder($product = createProduct(['price' => 1800]), OrderStatus::Draft);

    expect(fn () => (new Cart($order))->add($product, 5))->toThrow(AuthenticationException::class)
        ->and($order->refresh()->total)->toBe(1800)
        ->and($order->items->sole()->quantity)->toBe(1);
});

it('says that something went wrong if Stripe fails', function () {
    config(['ecommerce.secret' => 'sk_test_wrong']);
    createCart($product = createProduct(), OrderStatus::Draft);

    Livewire::test(ShoppingCart::class)
        ->call('add', $product->id)
        ->assertSee('Something went wrong')
        ->call('remove', $product->id)
        ->assertSee('Something went wrong')
        ->assertSee('Tassa');
});

it('still opens if Stripe refuses the new amount', function () {
    config(['ecommerce.secret' => 'sk_test_wrong']);
    $order = createCart($product = createProduct(['price' => 1800]), OrderStatus::Draft);
    $product->update(['public' => false]);

    Livewire::test(ShoppingCart::class)->assertOk();

    expect($order->refresh()->total)->toBe(1800);
});

it('starts again once the order is paid', function () {
    $product = createProduct(['price' => 1800]);
    $cart = Livewire::test(ShoppingCart::class)->call('add', $product->id);
    $paid = Order::sole();
    $paid->update(['status' => OrderStatus::Succeeded]);

    // The page was open before paying.
    $cart->call('remove', $product->id);
    expect(Order::count())->toBe(1);

    $cart->call('add', $product->id);
    expect(Cart::current()->order->id)->not->toBe($paid->id)
        ->and($paid->refresh())->status->toBe(OrderStatus::Succeeded)->total->toBe(1800);
});

it('keeps the cart in an encrypted cookie, renewed with each visit', function () {
    $this->freezeSecond();
    config(['ecommerce.cart_lifetime' => 7]);
    $id = (string) createOrder(createProduct(), OrderStatus::Cart)->id;

    $response = $this->withCookie(Cart::COOKIE, $id)->get(route('ecommerce.checkout'))
        ->assertSee('Tassa')
        ->assertCookie(Cart::COOKIE, $id);

    expect($response->getCookie(Cart::COOKIE, decrypt: false))
        ->getValue()->not->toBe($id)
        ->getExpiresTime()->toBe(now()->addDays(7)->getTimestamp());
});

it('creates a single order when it changes twice in a request', function () {
    Cart::current()->add(createProduct());
    Cart::current()->add(createProduct(['name' => 'Plat']));

    expect(Order::sole()->items)->toHaveCount(2);
});

it('forgets the cart once it is paid', function () {
    $order = createCart(createProduct());

    Livewire::test(CheckoutReview::class, ['order' => $order])->call('clearCart');

    expect(Cookie::queued(Cart::COOKIE)->isCleared())->toBeTrue()
        ->and(Cart::current()->order->exists)->toBeFalse();
});

it('is empty after paying', function () {
    createCart(createProduct(), OrderStatus::Succeeded);

    Livewire::test(ShoppingCart::class)->assertDontSee('Tassa');
});

it('does not change an order that has just been paid', function () {
    $order = createOrder($product = createProduct(), OrderStatus::Draft);
    Order::whereKey($order)->update(['status' => OrderStatus::Succeeded]);

    (new Cart($order))->add($product);
    (new Cart($order))->remove($product);

    expect($order->refresh()->items->sole()->quantity)->toBe(1);
});
