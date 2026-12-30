<div
  x-data="{ open: false }"
  x-init="$nextTick(() => $dispatch('update-cart-count', { count: {{ $cart->count() }} }))"
  x-on:toggle-cart.window="open = !open"
  x-on:add-to-cart.window="$wire.add($event.detail.productId, $event.detail.quantity); open = true"
>
  <x-ecommerce::slide-over>
    <div class="flex flex-col justify-between h-full">
      <div>
        <h2 x-ref="title" tabindex="-1" class="outline-none! font-serif text-4xl md:text-5xl text-center leading-tight">@lang('Your Cart')</h2>
        <p role="status" class="text-sm text-center mb-4 md:mb-10">
          @if($cart->isEmpty())
            @lang('is currently empty')
          @else
            {{ trans_choice('contains 1 product|contains :count products', $cart->count(), ['count' => $cart->count()]) }}
          @endif
        </p>
        @error('cart')
          <p role="alert" class="mb-4 text-sm text-center text-red-700">{{ $message }}</p>
        @enderror
      </div>

      @if($cart->isEmpty())

      <div class="grow overflow-y-auto -mx-1 px-1">
        <div class="h-full flex items-center justify-center">
          <div class="w-full text-center">
            <div class="text-sm mb-6">
              @lang("Looks like there's nothing in your cart.")
            </div>
            <a href="{{ url(config('ecommerce.shop_path')) }}" class="block px-10 py-3 font-semibold text-sm border border-black hover:bg-black hover:text-white transition-colors duration-300">@lang('Start Shopping')</a>
          </div>
        </div>
      </div>

      @else

      <div class="grow overflow-y-auto -mx-1 px-1">
        @foreach($order->items as $item)
          <x-ecommerce::cart-item :item="$item" />
        @endforeach
      </div>

      <div class="text-sm">
        <x-ecommerce::order-totals :order="$order" class="mb-4" />
        <a
          href="{{ route('ecommerce.checkout') }}"
          class="block w-full py-3 bg-black text-lg text-white text-center leading-none"
        >@lang('Checkout')</a>
        <button
          x-on:click="open = false"
          class="block mx-auto mt-1 py-1 text-sm underline"
        >@lang('Continue Shopping')</button>
      </div>

      @endif
    </div>
  </x-ecommerce::slide-over>
</div>
