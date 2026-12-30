<?php

namespace Polar\Ecommerce\Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use Polar\Ecommerce\Tests\TestCase;

/** With a database, and with Stripe in test mode. */
abstract class FeatureTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        $secret = (string) getenv('STRIPE_SECRET');

        if ($secret === '') {
            $this->markTestSkipped('Stripe secret key not set.');
        }

        if (! str_starts_with($secret, 'sk_test_')) {
            throw new InvalidArgumentException('Tests may not be run with a production Stripe key.');
        }

        parent::setUp();

        config(['ecommerce.secret' => $secret]);

        $this->withoutVite();
    }

    protected function defineRoutes($router): void
    {
        Route::get('login', fn () => '')->name('login');
    }

    protected function defineDatabaseMigrations(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../../database/migrations');

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('thumbnail_url')->nullable();
            $table->integer('price');
            $table->integer('stock')->nullable();
            $table->boolean('public')->default(true);
            $table->timestamps();
        });
    }
}
