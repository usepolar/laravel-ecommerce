{{-- Hidden until Stripe says that this device has a wallet. --}}
<section id="express-checkout" class="mb-10" hidden>
  <h2 class="mb-4 text-sm text-center text-gray-600">@lang('Express checkout')</h2>

  <div id="express-checkout-element"></div>
  <p id="express-error" role="alert" class="mt-2 text-sm text-red-700"></p>

  <x-ecommerce::checkout.terms class="mt-3 text-center" />

  <div class="flex items-center mt-8 text-sm text-gray-600">
    <span class="grow border-t border-gray-300"></span>
    <span class="px-4">@lang('or')</span>
    <span class="grow border-t border-gray-300"></span>
  </div>
</section>
