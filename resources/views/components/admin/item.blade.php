{{-- Without an image if the product was deleted: the item is null. --}}
@props(['item', 'name' => $item?->productName()])

<div {{ $attributes->class('flex items-center gap-3') }}>
    @if ($item)
        <x-ecommerce::admin.thumbnail :item="$item" class="w-8 shrink-0" />
    @endif
    <div class="min-w-0 flex-1 text-sm font-medium text-zinc-800 dark:text-white">{{ $name }}</div>
    {{ $slot }}
</div>
