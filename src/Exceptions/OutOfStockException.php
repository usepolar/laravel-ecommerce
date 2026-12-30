<?php

namespace Polar\Ecommerce\Exceptions;

use Exception;
use Polar\Ecommerce\Contracts\Product;

class OutOfStockException extends Exception
{
    public function __construct(public readonly Product $product)
    {
        parent::__construct(__(':name is no longer available.', ['name' => $product->productName()]));
    }
}
