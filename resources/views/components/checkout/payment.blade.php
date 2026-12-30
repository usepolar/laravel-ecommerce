@php($field = 'rounded-xs border border-gray-300 bg-white px-3 py-2 [&.StripeElementInput--focus]:outline-2 [&.StripeElementInput--focus]:outline-offset-2 [&.StripeElementInput--focus]:outline-black [&.StripeElementInput--invalid]:border-red-700')

<section class="my-8">
  <h2 class="mb-3 font-semibold">@lang('Payment')</h2>

  <label class="block mb-3">
    <span class="block text-sm text-gray-700 mb-1">@lang('Card number')</span>
    <div id="cardNumber-element" class="{{ $field }}"></div>
  </label>

  <div class="flex space-x-4">
    <label class="w-1/2">
      <span class="block text-sm text-gray-700 mb-1">@lang('Expiry')</span>
      <div id="cardExpiry-element" class="{{ $field }}"></div>
    </label>

    <label class="w-1/2">
      <span class="block text-sm text-gray-700 mb-1">CVC</span>
      <div id="cardCvc-element" class="{{ $field }}"></div>
    </label>
  </div>

  <p id="card-error" role="alert" class="mt-2 text-sm text-red-700"></p>
</section>
