<?php

use Livewire\Component;
use Polar\Ecommerce\Livewire\ManagesShop;
use Polar\Ecommerce\Models\Order;
use Polar\Ecommerce\Models\OrderItem;

/** The products with more units sold this year. */
new class extends Component
{
    use ManagesShop;

    public function with(): array
    {
        return [
            'items' => OrderItem::query()
                ->whereIn('order_id', Order::successful()->where('paid_at', '>=', now()->startOfYear())->select('id'))
                ->groupBy('product_id')
                ->selectRaw('product_id, max(name) as name, sum(quantity) as sold')
                ->orderByDesc('sold')
                ->orderBy('name')
                ->limit(6)
                ->get(),
        ];
    }
};
?>

<flux:card>
    <flux:heading level="2" size="lg">{{ __('Best sellers of :year', ['year' => now()->year]) }}</flux:heading>
    <div class="mt-4 flex flex-col gap-4">
        @forelse ($items as $item)
            <x-ecommerce::admin.item :item="$item->product" :name="$item->product?->productName() ?? $item->name" wire:key="item-{{ $item->product_id }}">
                <flux:text class="whitespace-nowrap tabular-nums">{{ trans_choice(':count unit|:count units', (int) $item->sold) }}</flux:text>
            </x-ecommerce::admin.item>
        @empty
            <flux:text>{{ __('No sales yet.') }}</flux:text>
        @endforelse
    </div>
</flux:card>
