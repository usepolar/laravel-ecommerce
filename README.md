# Laravel Ecommerce

[![Latest Version on Packagist](https://img.shields.io/packagist/v/polar/laravel-ecommerce.svg?style=flat-square)](https://packagist.org/packages/polar/laravel-ecommerce)
[![Total Downloads](https://img.shields.io/packagist/dt/polar/laravel-ecommerce.svg?style=flat-square)](https://packagist.org/packages/polar/laravel-ecommerce)

A small shop for Laravel apps that already have something to sell, such as books or prints. You keep your own model, and the package adds the cart, the checkout, the payment with Stripe, the emails and the pages to manage the orders.

It is made with Livewire, for shops with one kind of product and one currency. It does not handle taxes, shipping costs or discounts yet.

## Requirements

PHP 8.3, Laravel 12 or 13, Livewire 4 and Tailwind CSS 4.

The easiest is to start with the [Livewire starter kit](https://laravel.com/docs/starter-kits) of Laravel, which has a login and [Flux](https://fluxui.dev), the UI components of Livewire. The pages to manage the orders are made with Flux. In other apps, the package installs its free version.

## Installation

Install the package with Composer:

```bash
composer require polar/laravel-ecommerce
```

Publish its migrations:

```bash
php artisan vendor:publish --tag=ecommerce-migrations
```

And run them. They create the tables `orders`, `order_items`, `customers`, `addresses` and `payments`:

```bash
php artisan migrate
```

### Environment

Add the [API keys](https://dashboard.stripe.com/apikeys) of your Stripe account to the `.env`. The next section explains the secret of the webhook:

```dotenv
STRIPE_KEY=pk_...
STRIPE_SECRET=sk_...
STRIPE_WEBHOOK_SECRET=whsec_...
```

And the address that gets an email with each new order:

```dotenv
SHOP_ORDERS_EMAIL=orders@example.com
```

These other variables are optional:

| Variable | What it is | Default |
| --- | --- | --- |
| `SHOP_CONTACT_EMAIL` | The address for the customers who need help | `MAIL_FROM_ADDRESS` |
| `SHOP_CURRENCY` | The currency of the prices | `EUR` |
| `SHOP_LOW_STOCK_THRESHOLD` | The units left from which a product has low stock | `10` |

### Stripe webhook

Stripe tells the shop that an order is paid through a webhook. Create it in the Stripe dashboard:

- URL: `https://your-site.com/stripe/webhook`
- Events: `payment_intent.succeeded` and `payment_intent.payment_failed`

Its signing secret is the `STRIPE_WEBHOOK_SECRET`.

In local you don't need the secret. To receive the webhook there, use the [Stripe CLI](https://docs.stripe.com/stripe-cli):

```bash
stripe listen --forward-to your-site.test/stripe/webhook
```

### Apple Pay and Google Pay

The checkout shows their buttons above the form, in the browsers that support them. In the Stripe Dashboard, enable both in the payment methods and add your domain to the payment method domains, in test and in live. The site needs HTTPS.

### Styles and scripts

Add these lines to `resources/css/app.css`, after the import of Tailwind. The starter kit only needs the last one, the views of the package:

```css
@import '../../vendor/livewire/flux/dist/flux.css';

@custom-variant dark (&:where(.dark, .dark *));

@source '../../vendor/polar/laravel-ecommerce/resources/views';
```

The checkout loads `resources/css/app.css` and `resources/js/app.js`. Livewire includes Alpine: don't start another one in your JavaScript.

### Preparing your model

The table of your products needs two columns:

- `price`: an integer, in cents.
- `stock`: an integer, or null if it is unlimited.

Add the interface and the trait to the model:

```php
use Polar\Ecommerce\Contracts\Product as ProductContract;
use Polar\Ecommerce\HasOrders;

class Product extends Model implements ProductContract
{
    use HasOrders;
}
```

The shop shows the `name` and the `thumbnail_url` of the product. If yours are called something else, add these methods to the model:

```php
public function productName(): ?string
{
    return $this->title;
}

public function productThumbnail(): ?string
{
    return $this->cover_url;
}
```

### Configuration

Publish the config file:

```bash
php artisan vendor:publish --tag=ecommerce-config
```

And set your model in `config/ecommerce.php`, if it is not `App\Models\Product`:

```php
'product_model' => App\Models\Book::class,
```

Set also `checkout.privacy_url` and `checkout.terms_url`, the pages with your privacy policy and your conditions of sale: the checkout links to them. The privacy policy has to mention the cookie of the cart, `ecommerce_cart`, which lasts 30 days since the last visit, and the `sessionStorage` of the browser, which keeps what the customer writes in the checkout until they pay or close the tab.

There you can also change the countries you ship to, the page of the shop and the URLs, among others.

## Usage

```blade
{{-- In the layout, once: the cart, hidden until it is opened --}}
<x-ecommerce::cart />

{{-- Anywhere: opens the cart --}}
<x-ecommerce::cart-button />

{{-- In the page of a product --}}
<x-ecommerce::add-to-cart :product="$product" />
```

### Customizing the views

Publish the views to change how the shop looks:

```bash
php artisan vendor:publish --tag=ecommerce-views
```

They are copied to `resources/views/vendor/ecommerce`. Keep only the ones you change and delete the rest, so that they still get the updates of the package.

### Emails

| When | Who gets it |
| --- | --- |
| An order is paid | The customer, and `SHOP_ORDERS_EMAIL` |
| An order is marked as shipped | The customer |

The email of a new order has a button to mark it as shipped. It opens a page that asks for the tracking number, and needs no login: whoever has the link can use it, so don't forward that email. The link uses the `APP_URL` of your `.env`.

**They need a queue worker.** Without one, the orders are paid but nobody gets an email. In production, keep this command running:

```bash
php artisan queue:work
```

In local, or in a small site without a worker, `QUEUE_CONNECTION=sync` in the `.env` sends them right away.

The customer gets them in the language they used to buy: English, Catalan or Spanish.

### Managing the orders

The package has two pages for your admin:

- `/admin/orders`: the list of orders.
- `/admin/orders/{order}`: an order, where you can also mark it as shipped.

They open inside the layout of your app, with your own menu. To change their URL, set `orders.path` in the config.

Your app has to have a login: the package does not add users.

To use them:

**1. Say who can manage the shop**, in the `boot` method of `app/Providers/AppServiceProvider.php`. Until you do, nobody can open the pages. For example, if your users have an `is_admin` column:

```php
Gate::define('manage-shop', fn (User $user) => $user->is_admin);
```

**2. Add a link to your menu:**

```blade
<a href="{{ route('ecommerce.orders.index') }}">Orders</a>
```

**3. Add Flux to your layout**, `resources/views/layouts/app.blade.php`. The starter kit already has it. The toast shows the messages, such as "Order saved":

```blade
<head>
    ...
    @fluxAppearance
</head>
<body>
    ...
    <flux:toast />
    @fluxScripts
</body>
```

### Dashboard

These components are for the home page of your admin. Put the ones you want, for those who pass the `manage-shop` gate:

```blade
<livewire:ecommerce.dashboard.sales />
<livewire:ecommerce.dashboard.orders-to-ship />
<livewire:ecommerce.dashboard.best-sellers />
<livewire:ecommerce.dashboard.low-stock :href="route('products.index')" />

{{-- Needs Flux Pro --}}
<livewire:ecommerce.dashboard.sales-chart />
```

The `href` of the low stock is optional: your page with all the products.

### Laravel Boost

The package has a skill for [Laravel Boost](https://laravel.com/docs/boost), which explains it to your AI agent. `php artisan boost:install` adds it.

## Testing

```bash
composer test
```

The feature tests use Stripe, and are skipped without a key. Copy `phpunit.xml.dist` to `phpunit.xml` and set there the `STRIPE_SECRET` of a test account.

## Upgrading

To update, follow the [upgrade guide](UPGRADE.md).

## Changelog

Please see [CHANGELOG](CHANGELOG.md) for more information on what has changed recently.

## Security Vulnerabilities

If you've found a bug regarding security please mail [victor@polar.cat](mailto:victor@polar.cat) instead of using the issue tracker.

## Credits

- [Victor Guerrero](https://github.com/vguerrerobosch)

## License

The MIT License (MIT). Please see [License File](LICENSE) for more information.
