<?php

namespace Polar\Ecommerce\Exceptions;

use Exception;
use Polar\Ecommerce\Cart;
use Polar\Ecommerce\Contracts\Product;

class TooManyUnitsException extends Exception
{
    public function __construct(public readonly Product $product)
    {
        parent::__construct(__('You can buy up to :count units of :name.', ['count' => Cart::MAX_QUANTITY, 'name' => $product->productName()]));
    }
}
