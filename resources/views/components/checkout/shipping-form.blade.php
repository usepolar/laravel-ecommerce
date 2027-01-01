@props(['countries'])

{{-- Sent when paying: see checkout/stripe. Until then, only in this tab. --}}
<form
  id="shipping-form"
  x-data="{ saved: $persist({}).as('ecommerce_checkout').using(sessionStorage) }"
  x-init="Object.assign($wire, saved)"
  x-on:input="saved[$event.target.id] = $event.target.value"
  x-on:order-paid.window="saved = {}"
>
  <h2 class="mb-3 font-semibold">@lang('Contact')</h2>
  <div class="mb-3">
    <x-ecommerce::label for="email" value="{{ __('Email') }}" />
    <x-ecommerce::input id="email" name="email" type="email" class="mt-1 block w-full" wire:model="email" required autocomplete="email" />
    <x-ecommerce::input-error for="email" class="mt-2" />
  </div>

  <h2 class="mt-8 mb-3 font-semibold">@lang('Shipping Address')</h2>
  <div class="mb-3">
    <x-ecommerce::label for="name" value="{{ __('Full name') }}" />
    <x-ecommerce::input id="name" name="name" type="text" class="mt-1 block w-full" wire:model="name" required autocomplete="name" />
    <x-ecommerce::input-error for="name" class="mt-2" />
  </div>
  <div class="mb-3">
    <x-ecommerce::label for="address_line_1" value="{{ __('Address') }}" />
    <x-ecommerce::input id="address_line_1" type="text" class="mt-1 block w-full" wire:model="address_line_1" required autocomplete="shipping address-line1" />
    <x-ecommerce::input-error for="address_line_1" class="mt-2" />
  </div>
  <div class="mb-3">
    <x-ecommerce::label for="address_line_2" value="{{ __('Address line 2 (optional)') }}" />
    <x-ecommerce::input id="address_line_2" type="text" class="mt-1 block w-full" wire:model="address_line_2" autocomplete="shipping address-line2" />
    <x-ecommerce::input-error for="address_line_2" class="mt-2" />
  </div>

  <div class="flex space-x-4 mb-3">
    <div class="w-1/2">
      <x-ecommerce::label for="zip" value="{{ __('Postal Code') }}" />
      <x-ecommerce::input id="zip" type="text" class="mt-1 block w-full" wire:model="zip" required autocomplete="shipping postal-code" />
      <x-ecommerce::input-error for="zip" class="mt-2" />
    </div>
    <div class="w-1/2">
      <x-ecommerce::label for="city" value="{{ __('City') }}" />
      <x-ecommerce::input id="city" type="text" class="mt-1 block w-full" wire:model="city" required autocomplete="shipping address-level2" />
      <x-ecommerce::input-error for="city" class="mt-2" />
    </div>
  </div>

  {{-- By rows: the browser makes a select shorter than an input. --}}
  <div class="grid grid-cols-2 gap-x-4 mb-3">
    <div class="grid grid-rows-subgrid row-span-3">
      <x-ecommerce::label for="country" value="{{ __('Country') }}" />
      @if (count($countries) === 1)
        <x-ecommerce::input id="country" type="text" class="mt-1 block w-full opacity-50" :value="reset($countries)" disabled />
      @else
        <x-ecommerce::select id="country" class="mt-1 block w-full" wire:model="country" required autocomplete="shipping country" :options="$countries" />
      @endif
      <x-ecommerce::input-error for="country" class="mt-2" />
    </div>
    <div class="grid grid-rows-subgrid row-span-3">
      <x-ecommerce::label for="state" value="{{ __('State/Province') }}" />
      <x-ecommerce::input id="state" type="text" class="mt-1 block w-full" wire:model="state" required autocomplete="shipping address-level1" />
      <x-ecommerce::input-error for="state" class="mt-2" />
    </div>
  </div>
  <div class="mb-3">
    <x-ecommerce::label for="phone" value="{{ __('Phone') }}" />
    <x-ecommerce::input id="phone" type="text" class="mt-1 block w-full" wire:model="phone" required autocomplete="tel" />
    <x-ecommerce::input-error for="phone" class="mt-2" />
  </div>
  <x-ecommerce::input-error for="payment" class="mb-3" />
</form>
