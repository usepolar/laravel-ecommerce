<?php

use Livewire\Component;
use Polar\Ecommerce\Livewire\ManagesShop;

/** The products that are running out, or that ran out. */
new class extends Component
{
    use ManagesShop;

    /** The page with all of them, if the app has one. */
    public ?string $href = null;

    public function with(): array
    {
        $products = config('ecommerce.product_model')::lowStock();

        return [
            'count' => $products->count(),
            'products' => $products->orderBy('stock')->limit(6)->get(),
        ];
    }
};
?>

<flux:card>
    <div class="flex items-center justify-between gap-4">
        <flux:heading level="2" size="lg">{{ __('Low stock') }}</flux:heading>
        @if ($href && $count > $products->count())
            <flux:link class="text-sm" :href="$href" wire:navigate>{{ __('See all :count', ['count' => $count]) }}</flux:link>
        @endif
    </div>
    <div class="mt-4 flex flex-col gap-4">
        @forelse ($products as $product)
            <x-ecommerce::admin.item :item="$product" wire:key="product-{{ $product->getKey() }}">
                <flux:badge size="sm" :color="$product->isOutOfStock() ? 'red' : 'amber'" class="tabular-nums">{{ $product->isOutOfStock() ? __('Out of stock') : $product->stock }}</flux:badge>
            </x-ecommerce::admin.item>
        @empty
            <flux:text>{{ __('All the products are in stock.') }}</flux:text>
        @endforelse
    </div>
</flux:card>
