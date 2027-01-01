<?php

use App\Models\Product;

return [

    /*
    |--------------------------------------------------------------------------
    | Product Model
    |--------------------------------------------------------------------------
    |
    | The model of the products that you sell. It has to implement the
    | Product interface of the package, and to use the HasOrders trait.
    |
    */

    'product_model' => Product::class,

    /*
    |--------------------------------------------------------------------------
    | Currency
    |--------------------------------------------------------------------------
    |
    | The currency of the prices, as a code of three letters. The orders
    | don't keep theirs, so choose it before you sell the first product.
    |
    */

    'currency' => env('SHOP_CURRENCY', 'EUR'),

    /*
    |--------------------------------------------------------------------------
    | Countries
    |--------------------------------------------------------------------------
    |
    | The codes of the countries that you ship to, such as ['ES', 'FR'].
    | Leave it empty to ship to all of them.
    |
    */

    'countries' => [],

    /*
    |--------------------------------------------------------------------------
    | Low Stock Threshold
    |--------------------------------------------------------------------------
    |
    | A product has low stock when it has this many units left, or fewer.
    |
    */

    'low_stock_threshold' => env('SHOP_LOW_STOCK_THRESHOLD', 10),

    /*
    |--------------------------------------------------------------------------
    | Shop Path
    |--------------------------------------------------------------------------
    |
    | The page with the products, where the cart and the checkout send the
    | customers to continue shopping.
    |
    */

    'shop_path' => '/',

    /*
    |--------------------------------------------------------------------------
    | Contact Email
    |--------------------------------------------------------------------------
    |
    | The address shown to the customers who need help with their order.
    |
    */

    'contact_email' => env('SHOP_CONTACT_EMAIL', env('MAIL_FROM_ADDRESS')),

    /*
    |--------------------------------------------------------------------------
    | Cart Lifetime
    |--------------------------------------------------------------------------
    |
    | How many days a cart is kept since the last visit. It is in a cookie,
    | ecommerce_cart: say so in your privacy policy.
    |
    */

    'cart_lifetime' => 30,

    /*
    |--------------------------------------------------------------------------
    | Checkout
    |--------------------------------------------------------------------------
    |
    | The prefix is for the URL of the checkout and of the Stripe webhook.
    |
    | The middleware is for what your shop needs, such as auth to sell only to
    | your users. Keep web: it encrypts the cookie of the cart. Livewire only
    | runs yours when the page opens: for its buttons too, use
    | Livewire::addPersistentMiddleware().
    |
    | The checkout links to your privacy policy and to your conditions of
    | sale, with the returns, when you set their URLs.
    |
    */

    'checkout' => [
        'prefix' => '',
        'middleware' => ['web'],
        'privacy_url' => null,
        'terms_url' => null,
    ],

    /*
    |--------------------------------------------------------------------------
    | Orders
    |--------------------------------------------------------------------------
    |
    | The URL and the middleware of the pages to manage the orders. The gate
    | manage-shop says who can open them. The email gets a message with each
    | new order: for more than one address, separate them with commas.
    |
    */

    'orders' => [
        'path' => 'admin/orders',
        'middleware' => ['web', 'auth'],
        'email' => env('SHOP_ORDERS_EMAIL'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Stripe Keys
    |--------------------------------------------------------------------------
    |
    | The publishable key is for the page of the checkout, and the secret one
    | for the server.
    |
    */

    'key' => env('STRIPE_KEY'),

    'secret' => env('STRIPE_SECRET'),

    /*
    |--------------------------------------------------------------------------
    | Stripe Webhook
    |--------------------------------------------------------------------------
    |
    | The secret that signs the webhook, so that nobody else can mark an order
    | as paid. You find it in the Stripe Dashboard. The tolerance is how old
    | an event can be, in seconds.
    |
    */

    'webhook' => [
        'secret' => env('STRIPE_WEBHOOK_SECRET'),
        'tolerance' => env('STRIPE_WEBHOOK_TOLERANCE', 300),
    ],

    /*
    |--------------------------------------------------------------------------
    | Stripe Fallback Locales
    |--------------------------------------------------------------------------
    |
    | Stripe writes the errors of the card, in English if it doesn't have the
    | language of the page. To use another one, such as Spanish in Catalan
    | pages: ['ca' => 'es'].
    |
    */

    'stripe_fallback_locales' => [],

];
