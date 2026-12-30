<?php

it('formats the prices, that are in cents', function (?int $amount, string $currency, string $price) {
    config(['ecommerce.currency' => $currency]);

    expect(format_price($amount))->toBe($price);
})->with([
    'euro' => [1800, 'EUR', '€18.00'],
    'in lowercase' => [1850, 'gbp', '£18.50'],
    'without cents' => [1800, 'JPY', '¥1,800'],
    'nothing' => [null, 'EUR', '€0.00'],
]);

it('formats the prices in the language of the page', function () {
    app()->setLocale('ca');

    expect(format_price(1800))->toBe("18,00\u{a0}€");
});
