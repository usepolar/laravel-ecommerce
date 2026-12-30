<?php

namespace Polar\Ecommerce\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Polar\Ecommerce\Cart;

class CheckoutController
{
    public function __invoke(): View|RedirectResponse
    {
        $cart = Cart::current();

        if ($cart->isEmpty()) {
            return redirect(config('ecommerce.shop_path'));
        }

        return view('ecommerce::checkout', ['order' => $cart->order]);
    }
}
