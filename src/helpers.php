<?php

use Illuminate\Support\Number;
use Symfony\Component\Intl\Currencies;

if (! function_exists('format_price')) {
    /** The amount is in cents, or in the smallest unit of the currency. */
    function format_price(?int $amount, ?string $currency = null): string
    {
        $currency = strtoupper($currency ?? config('ecommerce.currency'));

        return Number::currency(($amount ?? 0) / cents_per_unit($currency), $currency, app()->getLocale());
    }
}

if (! function_exists('cents_per_unit')) {
    /** How many of the smallest unit there are in one: 100 in EUR, 1 in JPY. */
    function cents_per_unit(?string $currency = null): int
    {
        return 10 ** Currencies::getFractionDigits(strtoupper($currency ?? config('ecommerce.currency')));
    }
}
