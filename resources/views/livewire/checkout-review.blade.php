<div
  x-data="{ open: false }"
  x-on:order-paid.window="$wire.clearCart()"
  x-on:order-changed.window="open = true; window.scrollTo({ top: 0, behavior: 'smooth' })"
>
  <h2 class="hidden lg:block mb-3 font-semibold">@lang('Order summary')</h2>

  {{-- On mobile, folded and with the total. --}}
  <button
    type="button"
    x-on:click="open = ! open"
    x-bind:aria-expanded="open"
    aria-controls="order-summary"
    class="lg:hidden flex items-center justify-between w-full py-2"
  >
    <span class="flex items-center text-sm">
      @lang('Order summary')
      <span class="ml-2 transition-transform" x-bind:class="{ 'rotate-180': open }"><x-ecommerce::icons.chevron-down class="w-4 h-4" role="presentation" /></span>
    </span>
    <span class="font-semibold">{{ format_price($order->total) }}</span>
  </button>

  @if ($changed)
    <p role="alert" class="my-3 text-sm text-red-700">@lang('Your cart has changed. Review the order before paying.')</p>
  @endif

  <div id="order-summary" class="hidden lg:block" x-bind:class="{ hidden: ! open }">
    @foreach($order->items as $item)
      <div class="{{ ! $loop->first ? 'border-t border-gray-300' : '' }}">
        <x-ecommerce::checkout.order-item :item="$item" />
      </div>
    @endforeach
    <x-ecommerce::order-totals :order="$order" large />
  </div>
</div>
