@props(['order', 'large' => false])

<div {{ $attributes->class('text-sm') }}>
  <div @class(['flex justify-between border-t', $large ? 'pt-4 pb-2 border-gray-300' : 'py-2 border-gray-200'])>
    <div>@lang('Subtotal')</div>
    <div>{{ format_price($order->items_total) }}</div>
  </div>
  <div @class(['flex justify-between', $large ? 'pt-2 pb-4' : 'py-2'])>
    <div>@lang('Shipping')</div>
    <div>{{ $order->adjustments_total ? format_price($order->adjustments_total) : __('Free') }}</div>
  </div>
  <div @class(['flex justify-between border-t', $large ? 'py-4 border-gray-300 text-base font-semibold' : 'py-2 border-gray-200'])>
    <div>@lang('Total')</div>
    <div>{{ format_price($order->total) }}</div>
  </div>
</div>
