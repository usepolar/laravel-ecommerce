<?php

namespace Polar\Ecommerce\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Polar\Ecommerce\Cart;
use Polar\Ecommerce\Models\Order;

class CheckoutReview extends Component
{
    public Order $order;

    /** The total that the customer sees. */
    #[Locked]
    public int $total;

    /** The quantity of each product that the customer sees, by its id. */
    #[Locked]
    public array $quantities;

    public bool $changed = false;

    /** Before paying: false if the order is no longer the one on the page. */
    public function confirm(): bool
    {
        (new Cart($this->order))->refresh();

        if ($this->order->isPaid() || $this->order->items->isEmpty()) {
            $this->redirect(url(config('ecommerce.shop_path')));

            return false;
        }

        $this->changed = $this->order->total !== $this->total || $this->quantities() != $this->quantities;

        $this->dispatch('total-updated', pay: __('Pay :total', ['total' => format_price($this->order->total)]), amount: $this->order->total);

        return ! $this->changed;
    }

    public function clearCart(): void
    {
        Cart::forget();
    }

    public function render(): View
    {
        $this->total = $this->order->total;
        $this->quantities = $this->quantities();

        return view('ecommerce::livewire.checkout-review');
    }

    private function quantities(): array
    {
        return $this->order->items->pluck('quantity', 'product_id')->all();
    }
}
