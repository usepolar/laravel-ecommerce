@props(['item'])

{{-- More than one stands out: it is the easy mistake when packing. --}}
<div class="flex shrink-0 flex-col-reverse items-end sm:flex-row sm:items-center sm:gap-3">
    <flux:text :variant="$item->quantity > 1 ? 'strong' : null" @class(['whitespace-nowrap tabular-nums', 'font-semibold' => $item->quantity > 1])>{{ $item->quantity }} × {{ format_price($item->unit_price) }}</flux:text>
    <flux:text variant="strong" class="min-w-16 text-end whitespace-nowrap tabular-nums">{{ format_price($item->total) }}</flux:text>
</div>
