<?php

use Livewire\Component;
use Polar\Ecommerce\Enums\OrderStatus;
use Polar\Ecommerce\Livewire\ManagesShop;
use Polar\Ecommerce\Models\Order;

/** The last paid orders that are not shipped yet. */
new class extends Component
{
    use ManagesShop;

    public function with(): array
    {
        $orders = Order::where('status', OrderStatus::Succeeded);

        return [
            'count' => $orders->count(),
            'orders' => $orders->with('customer')->latest('paid_at')->limit(6)->get(),
        ];
    }
};
?>

<flux:card>
    <div class="flex items-center justify-between gap-4">
        <flux:heading level="2" size="lg">{{ __('Orders to ship') }}</flux:heading>
        @if ($count > $orders->count())
            <flux:link class="text-sm" :href="route('ecommerce.orders.index', ['status' => 'succeeded'])" wire:navigate>{{ __('See all :count', ['count' => $count]) }}</flux:link>
        @endif
    </div>
    <div class="mt-4 divide-y divide-zinc-800/10 dark:divide-white/10">
        @forelse ($orders as $order)
            <a wire:key="order-{{ $order->id }}" href="{{ route('ecommerce.orders.show', $order) }}" wire:navigate class="flex items-center justify-between gap-4 py-3 last:pb-0">
                <x-ecommerce::admin.customer :order="$order">{{ $order->code }} · {{ $order->date()->diffForHumans() }}</x-ecommerce::admin.customer>
                <flux:text variant="strong" class="whitespace-nowrap tabular-nums">{{ format_price($order->total) }}</flux:text>
            </a>
        @empty
            <flux:text>{{ __('There are no orders to ship.') }}</flux:text>
        @endforelse
    </div>
</flux:card>
