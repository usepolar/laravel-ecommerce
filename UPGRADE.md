# Upgrade guide

## From 0.2.0 to 0.2.1

Nothing has to change in your code, but update your privacy policy, and your cookie policy if you have one:

- The cart is in a cookie, `ecommerce_cart`, for 30 days since the last visit to a page with the cart or the checkout. It has the number of the order, encrypted.
- What the customer writes in the checkout is in the `sessionStorage` of their browser, as `ecommerce_checkout`, until they pay or close the tab.

To keep the carts for more or fewer days, add `'cart_lifetime' => 30` to `config/ecommerce.php`.

The carts that are open when you update are lost.

Logging out no longer empties the cart. If your customers log in and share a computer, call `Cart::forget()` when they log out.

## From 0.1 to 0.2

Update your app first to PHP 8.3, Laravel 12 or 13, Livewire 4 and Tailwind CSS 4. Then change the version, and read the [README](README.md) again: the installation is different.

```bash
composer require polar/laravel-ecommerce:^0.2
```

If you had `wearefar/laravel-ecommerce` or `usepolar/laravel-ecommerce`, remove it first.

### Database

Don't publish the migrations of the package: they are for new apps. Make a backup, and create a migration with this. Change `products` and `products.name` if your products are in another table or column:

```php
public function up(): void
{
    Schema::table('orders', function (Blueprint $table) {
        $table->string('code')->nullable(false)->change();
        $table->unique('code');
        $table->foreign('shipping_address_id')->references('id')->on('addresses');
        $table->timestamp('paid_at')->nullable()->after('tracking_number');
    });

    Schema::table('order_items', function (Blueprint $table) {
        $table->renameColumn('item_id', 'product_id');
    });

    Schema::table('order_items', function (Blueprint $table) {
        $table->string('name')->nullable()->after('product_id');
        $table->index('product_id');
    });

    Schema::table('payments', function (Blueprint $table) {
        $table->index('order_id');
        $table->unique('stripe_id');
        $table->foreign('order_id')->references('id')->on('orders');
    });

    Schema::table('products', function (Blueprint $table) {
        $table->integer('stock')->nullable()->change();
    });

    // The orders keep the name of each product.
    DB::table('order_items')->update([
        'name' => DB::raw('(select name from products where products.id = order_items.product_id)'),
    ]);

    // The sales are counted by the date of the payment, which was not saved.
    DB::table('orders')->whereIn('status', ['succeeded', 'shipped', 'refunded'])->update(['paid_at' => DB::raw('created_at')]);

    // This status no longer exists.
    DB::table('orders')->where('status', 'pending')->update(['status' => 'draft']);

    // The unlimited stock is now null. Each sale lowered the -1 of before.
    DB::table('products')->where('stock', '<', 0)->update(['stock' => null]);
}
```

Before running it, correct your data. If it fails halfway, MySQL does not undo what is already changed:

- Two orders can't have the same code, nor two payments the same `stripe_id`.
- An order can't have an address that was deleted, nor a payment an order that was deleted. Set the `shipping_address_id` of those orders to null, and delete those payments.
- All the products with negative stock will be unlimited. If one of them is sold out, set its stock to 0.

These queries find the last two:

```php
DB::table('orders')->whereNotNull('shipping_address_id')->whereNotIn('shipping_address_id', DB::table('addresses')->select('id'))->get();
DB::table('payments')->whereNotIn('order_id', DB::table('orders')->select('id'))->get();
DB::table('products')->where('stock', '<', 0)->get();
```

If your `stock` column has a default value, or is not an `integer`, say it also in the migration.

### Config

Publish it again, with `--force`, and set your values:

```bash
php artisan vendor:publish --tag=ecommerce-config --force
```

| Before | Now |
| --- | --- |
| `order_item_model` | `product_model` |
| `order_item_nova_resource` | Removed |
| `prefix`, `middleware` | `checkout.prefix`, `checkout.middleware` |
| `shop_route`, the name of a route | `shop_path`, a URL |
| `admin_email`, an array | `orders.email`, a string separated with commas |
| `countries`, with their names | A list of codes, such as `['ES']`, or empty for all of them |

In the `.env`, `ADMIN_EMAIL` is now `SHOP_ORDERS_EMAIL`. `STRIPE_WEBHOOK_SECRET` is required, except in local.

### Code

The namespace is `Polar\Ecommerce`, not `WeAreFar\Ecommerce`.

| Before | Now |
| --- | --- |
| `WeAreFar\Ecommerce\OrderItem`, the interface | `Polar\Ecommerce\Contracts\Product` |
| `getNameAttribute()` and `getThumbnailAttribute()` of the product | `productName()` and `productThumbnail()` |
| `$order->addItem()`, `updateItem()`, `removeItem()` | `Cart::current()->add()`, `update()`, `remove()` |
| `getLowStockThreshold()` of the product | `protected static function lowStockThreshold(): int` |
| `$customer->orders` | `$customer->order` |
| `Order::factory()`, and the ones of the other models | Removed. If you had written them, call yours, such as `OrderFactory::new()` |
| `$order->items`, the products | The lines of the order, each one with its `product` |
| `$item->pivot->quantity` | `$item->quantity` |
| `$order->status === 'shipped'` | `$order->status === OrderStatus::Shipped` |
| `money()` | `format_price()` |
| `route('checkout')`, `route('stripe-webhook')` | `route('ecommerce.checkout')`, `route('ecommerce.stripe-webhook')` |

The URLs are the same, so there is nothing to change in Stripe. The webhook no longer needs to be excluded from the CSRF protection.

### Views

If you published the views, delete them and publish again only the ones you need: almost all of them have changed. The layout of the checkout is `components/app-layout.blade.php`, not `layouts/app.blade.php`.

| Before | Now |
| --- | --- |
| `<x-add-to-cart :id="$product->id" />` | `<x-ecommerce::add-to-cart :product="$product" />` |
| `<x-cart-button />` | `<x-ecommerce::cart-button />` |
| `<livewire:shopping-cart />` | `<x-ecommerce::cart />` |

The tags to publish are now `ecommerce-config`, `ecommerce-views` and `ecommerce-migrations`.

### Orders

The package no longer uses Nova. To manage the orders, define the `manage-shop` gate and add Flux to your layout, as the README explains.
