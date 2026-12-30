<?php

namespace Polar\Ecommerce\Tests;

use Flux\FluxServiceProvider;
use Illuminate\Database\Eloquent\Model;
use Livewire\LivewireServiceProvider;
use Orchestra\Testbench\TestCase as BaseTestCase;
use Polar\Ecommerce\EcommerceServiceProvider;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // As many apps do, except in production.
        Model::shouldBeStrict();
    }

    protected function getPackageProviders($app): array
    {
        return [LivewireServiceProvider::class, FluxServiceProvider::class, EcommerceServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set([
            'app.key' => 'base64:'.base64_encode(str_repeat('a', 32)),
            'database.default' => 'testing',
            'database.connections.testing.foreign_key_constraints' => true,
            'ecommerce.product_model' => Product::class,
            'ecommerce.orders.email' => 'admin@example.com',
            'ecommerce.webhook.secret' => null,
        ]);
    }
}
