<?php

use Illuminate\Database\Eloquent\Casts\Attribute;
use Polar\Ecommerce\Tests\Product;

it('has a stock, that can be unlimited', function (?int $stock, bool $isOutOfStock, bool $hasTwo) {
    expect(new Product(['stock' => $stock]))
        ->isOutOfStock()->toBe($isOutOfStock)
        ->hasStock(2)->toBe($hasTwo);
})->with([
    'some units' => [2, false, true],
    'not enough' => [1, false, false],
    'none' => [0, true, false],
    'negative' => [-1, true, false],
    'unlimited' => [null, false, true],
]);

it('has low stock from the units of the config', function (?int $stock, bool $hasLowStock) {
    config(['ecommerce.low_stock_threshold' => 5]);

    expect((new Product(['stock' => $stock]))->hasLowStock())->toBe($hasLowStock);
})->with([
    'enough' => [6, false],
    'low' => [5, true],
    'none' => [0, false],
    'unlimited' => [null, false],
]);

it('shows the name and the image that the app says', function () {
    $product = new class(['name' => 'tassa', 'thumbnail_url' => 'tassa.jpg']) extends Product
    {
        protected function name(): Attribute
        {
            return Attribute::get(fn (string $name): string => ucfirst($name));
        }

        public function productThumbnail(): ?string
        {
            return "https://example.com/{$this->thumbnail_url}";
        }
    };

    expect($product)
        ->productName()->toBe('Tassa')
        ->productThumbnail()->toBe('https://example.com/tassa.jpg');
});

it('can have no name and no image', function () {
    expect(new Product)->productName()->toBeNull()->productThumbnail()->toBeNull();
});
