<article wire:key="item-{{ $item->product_id }}" class="py-4 flex justify-between">
  <div class="w-20 h-20 md:w-24 md:h-24 mr-2">
    @if ($thumbnail = $item->product?->productThumbnail())
      <img src="{{ $thumbnail }}" alt="" class="w-full h-full object-contain object-left">
    @endif
  </div>
  <div class="grow mr-4">
    <h3 class="font-semibold text-sm">{{ $item->name }}</h3>
    <div class="text-xs">{{ $item->quantity }} &times; {{ format_price($item->unit_price) }}</div>
  </div>
  <span class="text-sm">{{ format_price($item->total) }}</span>
</article>
