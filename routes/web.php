<?php

use Illuminate\Support\Facades\Route;
use Polar\Ecommerce\Http\Controllers\CheckoutController;
use Polar\Ecommerce\Http\Controllers\StripeWebhookController;
use Polar\Ecommerce\Http\Middleware\VerifyStripeWebhookSignature;

Route::prefix(config('ecommerce.checkout.prefix'))->group(function () {
    Route::get('checkout', CheckoutController::class)
        ->middleware(config('ecommerce.checkout.middleware'))
        ->name('ecommerce.checkout');

    // Without the web middleware: Stripe has no CSRF token.
    Route::post('stripe/webhook', StripeWebhookController::class)
        ->middleware(VerifyStripeWebhookSignature::class)
        ->name('ecommerce.stripe-webhook');
});
