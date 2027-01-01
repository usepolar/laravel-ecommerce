{{-- Here from the start: the form does not move. Hidden without wallets. --}}
<section id="express-checkout" class="mb-10">
  <h2 class="mb-4 text-sm text-center text-gray-600">@lang('Express checkout')</h2>

  <div class="relative h-11">
    <div id="express-loading" aria-hidden="true" class="absolute inset-0 grid grid-cols-2 gap-2 animate-pulse">
      <div class="rounded bg-gray-300"></div>
      <div class="rounded bg-gray-300"></div>
    </div>
    {{-- Higher: Stripe leaves 4px around the buttons, that have their own focus. --}}
    <div id="express-checkout-element" class="relative -top-1 [&_iframe]:outline-none!"></div>
  </div>
  <p id="express-error" role="alert" class="mt-2 text-sm text-red-700"></p>

  <x-ecommerce::checkout.terms class="mt-3 text-center" />

  <div class="flex items-center mt-8 text-sm text-gray-600">
    <span class="grow border-t border-gray-300"></span>
    <span class="px-4">@lang('or')</span>
    <span class="grow border-t border-gray-300"></span>
  </div>
</section>
