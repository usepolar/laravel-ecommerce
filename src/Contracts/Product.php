<?php

namespace Polar\Ecommerce\Contracts;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** A model that can be bought. See HasOrders. */
interface Product
{
    public function orders(): BelongsToMany;

    public function productName(): ?string;

    public function productThumbnail(): ?string;

    public function isOutOfStock(): bool;

    public function hasUnlimitedStock(): bool;

    public function hasStock(int $quantity): bool;
}
