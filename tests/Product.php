<?php

namespace Polar\Ecommerce\Tests;

use Illuminate\Database\Eloquent\Model;
use Polar\Ecommerce\Contracts\Product as ProductContract;
use Polar\Ecommerce\HasOrders;

class Product extends Model implements ProductContract
{
    use HasOrders;

    protected $guarded = [];

    protected static function booted(): void
    {
        static::addGlobalScope('public', fn ($query) => $query->where('public', true));
    }
}
