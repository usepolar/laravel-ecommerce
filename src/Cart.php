<?php

namespace Polar\Ecommerce;

use Closure;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Polar\Ecommerce\Contracts\Product;
use Polar\Ecommerce\Enums\OrderStatus;
use Polar\Ecommerce\Exceptions\NotEnoughStockException;
use Polar\Ecommerce\Exceptions\OutOfStockException;
use Polar\Ecommerce\Exceptions\TooManyUnitsException;
use Polar\Ecommerce\Models\Order;
use Polar\Ecommerce\Models\OrderItem;
use Stripe\Exception\ExceptionInterface;

/** An order until it is paid: its products can change. */
class Cart
{
    /** Of each product, also with unlimited stock: the totals have a limit. */
    public const MAX_QUANTITY = 999;

    /** Has the id of the order, encrypted by the web middleware of Laravel. */
    public const COOKIE = 'ecommerce_cart';

    public function __construct(public readonly Order $order) {}

    /** The cart of this browser, or a new one if it is already paid. */
    public static function current(): self
    {
        $cart = new self(Order::with('items')
            ->whereNotIn('status', OrderStatus::paid())
            ->findOrNew(self::currentId()));

        $cart->refresh();

        if ($cart->order->exists) {
            $cart->remember();
        }

        return $cart;
    }

    public static function forget(): void
    {
        Cookie::expire(self::COOKIE);
    }

    private static function currentId(): ?string
    {
        // Set or expired in this request: the browser doesn't have it yet.
        return Cookie::hasQueued(self::COOKIE)
            ? Cookie::queued(self::COOKIE)->getValue()
            : request()->cookie(self::COOKIE);
    }

    /** The days start again with each visit. */
    private function remember(): void
    {
        Cookie::queue(self::COOKIE, (string) $this->order->getKey(), config('ecommerce.cart_lifetime') * 24 * 60);
    }

    public function isEmpty(): bool
    {
        return $this->order->items->isEmpty();
    }

    /** How many units there are of all the products. */
    public function count(): int
    {
        return $this->order->items->sum('quantity');
    }

    public function add(Product $product, int $quantity = 1): void
    {
        $this->update($product, $quantity + ($this->item($product)->quantity ?? 0));
    }

    public function update(Product $product, int $quantity): void
    {
        if ($quantity <= 0) {
            $this->remove($product);

            return;
        }

        if ($product->isOutOfStock()) {
            throw new OutOfStockException($product);
        }

        if (! $product->hasStock($quantity)) {
            throw new NotEnoughStockException($product);
        }

        // A cart from before the limit can still go down.
        if ($quantity > max(self::MAX_QUANTITY, $this->item($product)->quantity ?? 0)) {
            throw new TooManyUnitsException($product);
        }

        if (! $this->order->exists) {
            $this->order->save();

            $this->remember();
        }

        $this->change(fn () => $this->saveItems([OrderItem::attributesFor($this->order, $product, $quantity)]));
    }

    public function remove(Product $product): void
    {
        if (! $this->order->exists) {
            return;
        }

        $this->change(fn () => $this->order->items()->where('product_id', $product->getKey())->delete());
    }

    /** With the current price and stock, and without the hidden products. */
    public function refresh(): void
    {
        if ($this->order->isPaid() || $this->isEmpty() || $this->isUpToDate()) {
            return;
        }

        try {
            $this->change(function (): void {
                $items = $this->currentItems();

                $this->order->items()->whereNotIn('product_id', $items->pluck('product_id'))->delete();
                $this->saveItems($items->all());
            });
        } catch (ExceptionInterface $exception) {
            report($exception);

            $this->order->refresh();
        }
    }

    /** One change at a time, or the total could be wrong. None once it is paid. */
    public function whileUnpaid(Closure $change): mixed
    {
        return DB::transaction(function () use ($change): mixed {
            Order::whereKey($this->order->getKey())->lockForUpdate()->first();

            $this->order->refresh();

            return $this->order->isPaid() ? null : $change();
        });
    }

    /** Nothing changes if Stripe refuses the new amount. */
    private function change(Closure $change): void
    {
        $this->whileUnpaid(function () use ($change): void {
            $change();

            $this->updateTotals();
            $this->order->payment()->first()?->updateAmount($this->order->total);
            $this->order->unsetRelation('payment');
        });
    }

    private function updateTotals(): void
    {
        $this->order->refresh();

        $this->order->items_total = $this->order->items->sum('total');
        $this->order->adjustments_total = 0; // TODO
        $this->order->total = $this->order->items_total + $this->order->adjustments_total;

        $this->order->save();
    }

    private function isUpToDate(): bool
    {
        $current = $this->currentItems();
        $saved = $this->order->items->map(fn (OrderItem $item): array => $item->attributesToArray());

        return $this->order->items_total === $current->sum('total')
            && $saved->keyBy('product_id')->all() == $current->keyBy('product_id')->all();
    }

    /** The items as they would be if they were added now. */
    private function currentItems(): Collection
    {
        return config('ecommerce.product_model')::findMany($this->order->items->pluck('product_id'))
            ->toBase()
            ->map(function (Product $product): array {
                $quantity = $this->item($product)->quantity;

                return OrderItem::attributesFor($this->order, $product, $product->hasStock($quantity) ? $quantity : max(0, $product->stock));
            })
            ->where('quantity', '>', 0);
    }

    private function saveItems(array $items): void
    {
        OrderItem::upsert($items, ['order_id', 'product_id']);
    }

    private function item(Product $product): ?OrderItem
    {
        return $this->order->items->firstWhere('product_id', $product->getKey());
    }
}
