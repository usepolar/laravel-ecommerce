<?php

namespace Polar\Ecommerce\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Polar\Ecommerce\Models\Order;

/** The signed link in the email of a new order. It needs no login. */
class ShipOrderController
{
    /** Changes nothing: the email filters open the links. */
    public function show(Order $order): Response
    {
        return response()->view('ecommerce::ship-order', ['order' => $order])->withHeaders([
            'Cache-Control' => 'no-store, private',
            'Referrer-Policy' => 'same-origin',
            'X-Robots-Tag' => 'noindex',
        ]);
    }

    public function ship(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate(['tracking_number' => ['nullable', 'string', 'max:191']]);

        $order->markAsShipped($data['tracking_number'] ?? null);

        return redirect($request->fullUrl());
    }
}
