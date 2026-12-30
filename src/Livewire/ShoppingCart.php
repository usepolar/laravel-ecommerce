<?php

namespace Polar\Ecommerce\Livewire;

use Closure;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Polar\Ecommerce\Cart;
use Polar\Ecommerce\Exceptions\NotEnoughStockException;
use Polar\Ecommerce\Exceptions\OutOfStockException;
use Polar\Ecommerce\Exceptions\TooManyUnitsException;
use Stripe\Exception\ExceptionInterface;

class ShoppingCart extends Component
{
    private Cart $cart;

    /** In each request, as it may have been paid in another tab. */
    public function boot(): void
    {
        $this->cart = Cart::current();
    }

    public function add(int $id, int $quantity = 1): void
    {
        $this->resetErrorBag();

        if (! $product = config('ecommerce.product_model')::find($id)) {
            $this->addError('cart', __('This product is no longer available.'));

            return;
        }

        $this->changeCart(fn () => $this->cart->add($product, $quantity));
    }

    public function remove(int $id): void
    {
        $this->resetErrorBag();

        if ($product = $this->cart->order->items->firstWhere('product_id', $id)?->product) {
            $this->changeCart(fn () => $this->cart->remove($product));
        }
    }

    public function increment(int $id): void
    {
        $this->add($id, 1);
    }

    /** Down to 1: to take a product out there is another button. */
    public function decrement(int $id): void
    {
        if ($this->cart->order->items->firstWhere('product_id', $id)?->quantity > 1) {
            $this->add($id, -1);
        }
    }

    private function changeCart(Closure $change): void
    {
        try {
            $change();
        } catch (OutOfStockException|NotEnoughStockException|TooManyUnitsException $exception) {
            $this->addError('cart', $exception->getMessage());
        } catch (ExceptionInterface $exception) {
            report($exception);

            $this->cart->order->refresh();
            $this->addError('cart', __('Something went wrong. Try again in a few minutes.'));
        }

        $this->dispatch('update-cart-count', count: $this->cart->count());
    }

    public function render(): View
    {
        return view('ecommerce::livewire.shopping-cart', ['cart' => $this->cart, 'order' => $this->cart->order]);
    }
}
