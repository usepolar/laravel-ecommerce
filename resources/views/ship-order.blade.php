@use(Polar\Ecommerce\Enums\OrderStatus)

<x-ecommerce::app-layout :title="__('Order :code', ['code' => $order->code])">
  <main class="max-w-xl mx-auto px-4 py-8 md:px-8 md:py-12 **:focus-visible:outline-2 **:focus-visible:outline-offset-2 **:focus-visible:outline-black">
    <x-ecommerce::application-logo class="h-8 lg:h-10 w-auto mx-auto mb-8" />

    <h1 class="mb-4 text-center font-serif text-3xl">{{ __('Order :code', ['code' => $order->code]) }}</h1>

    @if ($order->isReadyForShipping())
      <form method="post" class="mb-8 p-4 md:p-6 bg-gray-100">
        @csrf
        <x-ecommerce::label for="tracking_number" :value="__('Tracking number')" />
        <x-ecommerce::input id="tracking_number" name="tracking_number" class="w-full mt-1" maxlength="191" autocomplete="off" :value="old('tracking_number')" />
        <x-ecommerce::input-error for="tracking_number" class="mt-1" />
        <p class="mt-1 text-xs text-gray-600">@lang('Optional. It is included in the email.')</p>
        <button type="submit" class="block w-full mt-4 py-3 border border-black bg-black text-white text-sm font-semibold">@lang('Mark as shipped')</button>
        <p class="mt-2 text-center text-xs text-gray-600">@lang('The customer will get an email saying that the order is on its way.')</p>
      </form>

      <div class="mb-8 text-sm wrap-anywhere">
        @include('ecommerce::mail.order._address')
      </div>

      <h2 class="font-semibold">@lang('Order summary')</h2>
      <div class="divide-y divide-gray-300">
        @foreach ($order->items as $item)
          <x-ecommerce::checkout.order-item :item="$item" />
        @endforeach
        <div class="flex justify-between py-4 font-semibold">
          <span>@lang('Total')</span>
          <span>{{ format_price($order->total) }}</span>
        </div>
      </div>
    @else
      {{-- Without the address: the link never expires. --}}
      <p role="status" class="text-center">
        {{ match ($order->status) {
            OrderStatus::Shipped => __('This order is marked as shipped.'),
            OrderStatus::Refunded => __('This order is refunded.'),
            default => __('This order is not paid.'),
        } }}
      </p>
      @if ($order->status === OrderStatus::Shipped && $order->tracking_number)
        <p class="mt-2 text-center text-sm wrap-anywhere">@lang('Tracking number'): {{ $order->tracking_number }}</p>
      @endif
    @endif

    @if (Gate::has('manage-shop'))
      <p class="mt-8 text-center text-sm"><a href="{{ route('ecommerce.orders.show', $order) }}" class="underline">@lang('Manage order')</a></p>
    @endif
  </main>
</x-ecommerce::app-layout>
