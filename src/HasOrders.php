<?php

namespace Polar\Ecommerce;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Polar\Ecommerce\Models\Order;

/** Needs the columns price, in cents, and stock, null if unlimited. */
trait HasOrders
{
    /** @return BelongsToMany<Order, $this> */
    public function orders(): BelongsToMany
    {
        return $this->belongsToMany(Order::class, 'order_items', 'product_id', 'order_id')
            ->withPivot('quantity', 'unit_price', 'total');
    }

    /** The name in the shop. Override it if it is not in name. */
    public function productName(): ?string
    {
        return $this->name ?? null;
    }

    /** The URL of its image. Override it if it is not in thumbnail_url. */
    public function productThumbnail(): ?string
    {
        return $this->thumbnail_url ?? null;
    }

    public function isOutOfStock(): bool
    {
        return ! $this->hasUnlimitedStock() && $this->stock <= 0;
    }

    public function hasLowStock(): bool
    {
        return $this->stock > 0 && $this->stock <= static::lowStockThreshold();
    }

    public function hasUnlimitedStock(): bool
    {
        return $this->stock === null;
    }

    public function hasStock(int $quantity): bool
    {
        return $this->hasUnlimitedStock() || $this->stock >= $quantity;
    }

    /** Low or no stock. */
    #[Scope]
    protected function lowStock(Builder $query): void
    {
        $query->whereBetween('stock', [0, static::lowStockThreshold()]);
    }

    protected static function lowStockThreshold(): int
    {
        return config('ecommerce.low_stock_threshold');
    }
}
