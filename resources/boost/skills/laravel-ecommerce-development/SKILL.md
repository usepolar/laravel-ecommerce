---
name: laravel-ecommerce-development
description: "Work with the shop of polar/laravel-ecommerce: products, stock, cart, checkout, Stripe payments, orders and their emails. Activate when the code uses the Polar\\Ecommerce namespace, config/ecommerce.php, the x-ecommerce components or the views in resources/views/vendor/ecommerce, or when the user asks to change the cart, the checkout, the orders or how a product is sold. Do not activate for subscriptions or Laravel Cashier."
license: MIT
metadata:
  author: polar
---

# Laravel Ecommerce

A small shop with Livewire and Stripe: a cart, a checkout in one page, and two pages with Flux to manage the orders. The customers buy as guests. The README of the package, in `vendor/polar/laravel-ecommerce/README.md`, explains how to install it.

## Rules

- **Amounts are integers in cents**, or in the smallest unit of the currency. Show them with `format_price($amount)`.
- **Only the Stripe webhook marks an order as paid.** Never set the status to `Succeeded` by hand: `Order::markAsPaid()` also reduces the stock and sends the emails.
- **Change the cart only with `Cart`.** It keeps the totals and the Stripe payment up to date. Never edit `order_items` or the totals directly.
- **Do not edit the package in `vendor`.** Use the config, the methods of the model, the events or the published views.

## Products

The model in `product_model` of the config implements `Polar\Ecommerce\Contracts\Product` and uses `Polar\Ecommerce\HasOrders`. Its table needs `price`, in cents, and `stock`, null if it is unlimited.

```php
class Book extends Model implements ProductContract
{
    use HasOrders;

    // Only if the name is not in `name`, or the image in `thumbnail_url`.
    public function productName(): ?string
    {
        return $this->title;
    }

    public function productThumbnail(): ?string
    {
        return $this->cover_url;
    }
}
```

It also has `isOutOfStock()`, `hasLowStock()`, `hasStock($quantity)`, `hasUnlimitedStock()`, `orders()` and the `lowStock()` scope. A product that a global scope hides cannot be bought, and leaves the carts.

## Cart

```blade
<x-ecommerce::cart />                              {{-- Once, in the layout --}}
<x-ecommerce::cart-button />                       {{-- Opens the cart --}}
<x-ecommerce::add-to-cart :product="$product" />
```

A button of your own dispatches the same browser event:

```blade
<button x-data x-on:click="$dispatch('add-to-cart', { productId: {{ $product->id }}, quantity: 1 })">Buy</button>
```

From PHP:

```php
use Polar\Ecommerce\Cart;

$cart = Cart::current();
$cart->add($product, 2);
$cart->update($product, 1);
$cart->remove($product);
$cart->count();
$cart->order->total;
```

`add()` and `update()` throw `OutOfStockException`, `NotEnoughStockException` or `TooManyUnitsException` (over 999 units of a product), from `Polar\Ecommerce\Exceptions`, with a translated message for the customer.

## Orders

`Polar\Ecommerce\Models\Order` has `code`, `status`, `total`, `paid_at`, `items`, `customer`, `shippingAddress` and `payment`. Each item keeps the name and the price of the product when it was sold; its `product` is null if it was deleted.

| `OrderStatus` | Meaning |
| --- | --- |
| `Cart`, `Draft`, `Failed` | Not paid |
| `Succeeded` | Paid, to be shipped |
| `Shipped` | Shipped |
| `Refunded` | Refunded in Stripe, and changed here by hand |

- `Order::successful()`: the orders paid and not refunded. Use it for sales figures, by `paid_at`: `created_at` is when the cart was started.
- `$order->markAsShipped($trackingNumber)`: emails the customer.

To do something else when an order is paid or shipped, listen to the events, which have the `$order`:

```php
use Polar\Ecommerce\Events\OrderSucceeded;

Event::listen(function (OrderSucceeded $event): void {
    // $event->order
});
```

The pages of the orders are `route('ecommerce.orders.index')` and `route('ecommerce.orders.show', $order)`. Nobody can open them until the app defines the `manage-shop` gate. The email of a new order links to `ecommerce.orders.ship`, a signed page to mark it as shipped without logging in.

For the home page of the admin, with the same gate: `<livewire:ecommerce.dashboard.sales />`, `orders-to-ship`, `best-sellers`, `low-stock` (with an optional `href`) and `sales-chart`, which needs Flux Pro.

## Views

Publish them with `php artisan vendor:publish --tag=ecommerce-views`, keep in `resources/views/vendor/ecommerce` only the ones you change, and delete the rest. The package has no CSS: they use the Tailwind of the app, which needs the views of the package as a `@source`.

In `components/checkout/stripe.blade.php`, the script looks for the Livewire components and the elements of the page by name or id: keep them.

## Config

If `config/ecommerce.php` is published, keep every key inside `checkout`, `orders` and `webhook`: Laravel does not fill in the ones missing inside an array.

## In local

An order stays unpaid until the webhook arrives. Keep this running, with test keys:

```bash
stripe listen --forward-to your-site.test/stripe/webhook
```

The emails are queued: run `php artisan queue:work`, or set `QUEUE_CONNECTION=sync`.
