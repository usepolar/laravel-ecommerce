<?php

namespace Polar\Ecommerce\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Polar\Ecommerce\Contracts\Product;

/** A line of an order, with the name and price of when it was sold. */
class OrderItem extends Model
{
    protected $guarded = [];

    protected $primaryKey = null;

    public $incrementing = false;

    public $timestamps = false;

    protected $with = ['product'];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price' => 'integer',
            'total' => 'integer',
        ];
    }

    /** With the name and price that the product has now. */
    public static function attributesFor(Order $order, Product $product, int $quantity): array
    {
        return [
            'order_id' => $order->id,
            'product_id' => $product->getKey(),
            'name' => $product->productName(),
            'quantity' => $quantity,
            'unit_price' => $product->price,
            'total' => $quantity * $product->price,
        ];
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** Null if it was deleted. It may be hidden. */
    public function product(): BelongsTo
    {
        return $this->belongsTo(config('ecommerce.product_model'), 'product_id')->withoutGlobalScopes();
    }
}
