<?php

namespace Polar\Ecommerce\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Polar\Ecommerce\Enums\OrderStatus;
use Polar\Ecommerce\Events\OrderShipped;
use Polar\Ecommerce\Events\OrderSucceeded;

class Order extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'items_total' => 'integer',
            'adjustments_total' => 'integer',
            'total' => 'integer',
            'paid_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $order): void {
            // Without the characters that get confused.
            do {
                $order->code = strtoupper(Str::random(6));
            } while (preg_match('/[01ILO]/', $order->code) || static::where('code', $order->code)->exists());
        });
    }

    /** @return BelongsTo<Address, $this> */
    public function shippingAddress(): BelongsTo
    {
        return $this->belongsTo(Address::class, 'shipping_address_id');
    }

    public function customer(): MorphTo
    {
        return $this->morphTo();
    }

    /** @return HasOne<Payment, $this> */
    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    /** @return HasMany<OrderItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /** Paid and not refunded. */
    #[Scope]
    protected function successful(Builder $query): void
    {
        $query->whereIn('orders.status', [OrderStatus::Succeeded, OrderStatus::Shipped]);
    }

    /** Dispatches OrderSucceeded, only once. */
    public function markAsPaid(): bool
    {
        // Together: if the stock fails, Stripe sends the event again.
        $paid = DB::transaction(function (): bool {
            $paid = $this->changeUnpaidStatus(OrderStatus::Succeeded, ['paid_at' => now()]);

            if ($paid) {
                $this->reduceStock();
            }

            return $paid;
        });

        if ($paid) {
            OrderSucceeded::dispatch($this);
        }

        return $paid;
    }

    private function reduceStock(): void
    {
        // Always in the same order, so that two orders don't block each other.
        foreach ($this->items->sortBy('product_id') as $item) {
            $product = $item->product()->lockForUpdate()->first();

            if ($product && ! $product->hasUnlimitedStock()) {
                $product->forceFill(['stock' => max(0, $product->stock - $item->quantity)])->save();
            }
        }
    }

    public function markAsFailed(): bool
    {
        return $this->changeUnpaidStatus(OrderStatus::Failed);
    }

    /** In a single query, as Stripe may send two events at once. */
    private function changeUnpaidStatus(OrderStatus $status, array $values = []): bool
    {
        $changed = static::whereKey($this->getKey())
            ->whereNotIn('status', OrderStatus::paid())
            ->update(['status' => $status, ...$values]);

        $this->refresh();

        return (bool) $changed;
    }

    /** When it was paid or, until then, when the cart was started. */
    public function date(): CarbonInterface
    {
        return $this->paid_at ?? $this->created_at;
    }

    public function isPaid(): bool
    {
        return in_array($this->status, OrderStatus::paid(), true);
    }

    public function isReadyForShipping(): bool
    {
        return $this->status === OrderStatus::Succeeded;
    }

    /**
     * Dispatches OrderShipped, which emails the customer, only once.
     *
     * Without a tracking number it keeps the saved one. An empty one clears it.
     */
    public function markAsShipped(?string $trackingNumber = null): bool
    {
        // In a single query, as the button may be pressed twice.
        $shipped = (bool) static::whereKey($this->getKey())
            ->where('status', OrderStatus::Succeeded)
            ->update([
                'status' => OrderStatus::Shipped,
                ...($trackingNumber !== null ? ['tracking_number' => $trackingNumber ?: null] : []),
            ]);

        $this->refresh();

        if ($shipped) {
            OrderShipped::dispatch($this);
        }

        return $shipped;
    }
}
