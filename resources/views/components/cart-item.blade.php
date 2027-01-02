<article wire:key="item-{{ $item->product_id }}" class="border-t border-gray-200 py-4 flex items-center justify-between">
  <div class="w-20 h-20 md:w-24 md:h-24 mr-2 shrink-0">
    @if ($thumbnail = $item->product?->productThumbnail())
      <img src="{{ $thumbnail }}" alt="" class="w-full h-full object-contain">
    @endif
  </div>
  <div class="grow mr-4">
    <h3 class="font-semibold text-sm">{{ $item->name }}</h3>
    <div class="text-sm">{{ format_price($item->unit_price) }}</div>
    <button
      wire:click="remove({{ $item->product_id }})"
      x-on:click="$refs.title.focus()"
      class="text-xs underline text-left mt-3 py-1"
      aria-label="{{ __('Remove :product', ['product' => $item->name]) }}"
    >@lang('Remove')</button>
  </div>
  {{-- Without the zoom of a double tap, as they are pressed fast. --}}
  <div class="flex flex-col items-center px-2 touch-manipulation">
    <button
      wire:click="increment({{ $item->product_id }})"
      class="p-2"
      aria-label="{{ __('Increment quantity of :product', ['product' => $item->name]) }}"
    ><x-ecommerce::icons.chevron-up class="w-4 h-4" role="presentation" /></button>
    <span class="text-sm font-semibold">{{ $item->quantity }}</span>
    <button
      wire:click="decrement({{ $item->product_id }})"
      class="group p-2"
      @if ($item->quantity === 1) aria-disabled="true" @endif
      aria-label="{{ __('Decrement quantity of :product', ['product' => $item->name]) }}"
    ><x-ecommerce::icons.chevron-down class="w-4 h-4 group-aria-disabled:opacity-25" role="presentation" /></button>
  </div>
</article>
