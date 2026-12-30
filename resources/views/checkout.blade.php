<x-ecommerce::app-layout :title="__('Checkout')">
  <div
    x-data="{ paid: false, email: '', pay: @js(__('Pay :total', ['total' => format_price($order->total)])) }"
    x-on:total-updated.window="pay = $event.detail.pay"
    x-on:order-paid.window="paid = true; email = $event.detail.email; window.scrollTo(0, 0)"
    class="**:focus-visible:outline-2 **:focus-visible:outline-offset-2 **:focus-visible:outline-black"
  >
    <x-ecommerce::checkout.header />

    {{-- The colors reach the edges. The content is as wide as the header. --}}
    <main x-show="! paid" class="lg:grid lg:grid-cols-[1fr_minmax(0,38rem)_minmax(0,26rem)_1fr] lg:min-h-[calc(100vh-4rem)]">
      <h1 class="sr-only">@lang('Checkout')</h1>

      <aside class="bg-gray-200 lg:grid lg:grid-cols-subgrid lg:col-start-3 lg:col-span-2 lg:row-start-1">
        <div class="w-full max-w-xl mx-auto px-4 py-4 md:px-8 lg:max-w-none lg:self-start lg:pl-12 lg:py-10 lg:sticky lg:top-0">
          <livewire:ecommerce.checkout-review :order="$order" />
        </div>
      </aside>

      <div class="bg-gray-100 lg:grid lg:grid-cols-subgrid lg:col-start-1 lg:col-span-2 lg:row-start-1">
        <div class="w-full max-w-xl mx-auto px-4 py-6 md:px-8 lg:max-w-none lg:col-start-2 lg:pr-12 lg:py-10">
          <x-ecommerce::checkout.express />

          <livewire:ecommerce.checkout-shipping />

          @if ($url = config('ecommerce.checkout.privacy_url'))
            <p class="text-xs text-gray-600">
              @lang('We use this data to manage your order.')
              <a href="{{ url($url) }}" target="_blank" class="underline">@lang('Privacy policy')</a>
            </p>
          @endif

          <x-ecommerce::checkout.payment />

          <x-ecommerce::checkout.terms class="mb-3" />

          <button
            id="pay"
            type="submit"
            form="shipping-form"
            class="block w-full py-3 border border-black bg-black text-white text-sm font-semibold disabled:opacity-50"
            x-text="pay"
          ></button>
        </div>
      </div>
    </main>

    {{-- Not x-show, that waits for a frame: the title could not be focused. --}}
    <div
      hidden
      x-bind:hidden="! paid"
      x-effect="paid && $nextTick(() => $refs.thanks.focus())"
      class="flex items-center justify-center min-h-[calc(100vh-4rem)]"
    >
      <div class="max-w-lg p-6 text-center text-sm sm:text-base">
        <h1 x-ref="thanks" tabindex="-1" class="outline-none! font-serif text-3xl sm:text-4xl mb-4">@lang('Thank you for your order')</h1>
        <p class="mb-4 wrap-anywhere">{!! __('We will send the confirmation to :email.', ['email' => '<strong x-text="email"></strong>']) !!}</p>
        <p class="mb-8">{!! __('Order :code', ['code' => '<strong>'.e($order->code).'</strong>']) !!}</p>
        <a href="{{ url(config('ecommerce.shop_path')) }}" class="inline-block px-10 py-3 border border-black bg-black text-white text-sm font-semibold">@lang('Continue Shopping')</a>
        <p class="mt-8 text-sm text-gray-600">
          @lang("Didn't get it? Check your spam folder.")
          @if ($email = config('ecommerce.contact_email'))
            {!! __('Or write to us at :email.', ['email' => '<a href="mailto:'.e($email).'" class="underline">'.e($email).'</a>']) !!}
          @endif
        </p>
      </div>
    </div>
  </div>

  <x-ecommerce::checkout.stripe :order="$order" />
</x-ecommerce::app-layout>
