<?php

namespace Polar\Ecommerce\Exceptions;

use Exception;
use Polar\Ecommerce\Contracts\Product;

class NotEnoughStockException extends Exception
{
    public function __construct(public readonly Product $product)
    {
        parent::__construct(__('Only :count left of :name.', ['count' => $product->stock, 'name' => $product->productName()]));
    }
}
