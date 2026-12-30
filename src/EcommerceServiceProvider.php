<?php

namespace Polar\Ecommerce;

use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Polar\Ecommerce\Events\OrderShipped;
use Polar\Ecommerce\Events\OrderSucceeded;
use Polar\Ecommerce\Listeners\SendNewOrderNotification;
use Polar\Ecommerce\Listeners\SendOrderConfirmationNotification;
use Polar\Ecommerce\Listeners\SendOrderShippedNotification;
use Polar\Ecommerce\Livewire\CheckoutReview;
use Polar\Ecommerce\Livewire\CheckoutShipping;
use Polar\Ecommerce\Livewire\ShoppingCart;
use Polar\Ecommerce\Models\Customer;

class EcommerceServiceProvider extends ServiceProvider
{
    private const ADMIN_COMPONENTS = [
        'orders.index',
        'orders.show',
        'dashboard.sales',
        'dashboard.sales-chart',
        'dashboard.orders-to-ship',
        'dashboard.best-sellers',
        'dashboard.low-stock',
    ];

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/ecommerce.php', 'ecommerce');
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
        $this->loadRoutesFrom(__DIR__.'/../routes/orders.php');
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'ecommerce');
        $this->loadJsonTranslationsFrom(__DIR__.'/../resources/lang');

        Relation::morphMap(['customer' => Customer::class]);

        Livewire::component('ecommerce.shopping-cart', ShoppingCart::class);
        Livewire::component('ecommerce.checkout-shipping', CheckoutShipping::class);
        Livewire::component('ecommerce.checkout-review', CheckoutReview::class);

        foreach (self::ADMIN_COMPONENTS as $name) {
            Livewire::addComponent("ecommerce.{$name}", View::getFinder()->find("ecommerce::admin.{$name}"));
        }

        Event::listen(OrderSucceeded::class, SendNewOrderNotification::class);
        Event::listen(OrderSucceeded::class, SendOrderConfirmationNotification::class);
        Event::listen(OrderShipped::class, SendOrderShippedNotification::class);

        $this->publishes([__DIR__.'/../config/ecommerce.php' => config_path('ecommerce.php')], 'ecommerce-config');
        $this->publishes([__DIR__.'/../resources/views' => resource_path('views/vendor/ecommerce')], 'ecommerce-views');
        $this->publishesMigrations([__DIR__.'/../database/migrations' => database_path('migrations')], 'ecommerce-migrations');
    }
}
