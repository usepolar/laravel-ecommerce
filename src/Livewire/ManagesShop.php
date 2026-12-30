<?php

namespace Polar\Ecommerce\Livewire;

use Illuminate\Support\Facades\Gate;

/** For the components of the admin: only those who can manage the shop. */
trait ManagesShop
{
    /** Runs when the page opens and before each action. */
    public function bootManagesShop(): void
    {
        Gate::authorize('manage-shop');
    }
}
