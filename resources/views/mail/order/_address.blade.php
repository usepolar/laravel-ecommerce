@php($address = $order->shippingAddress)
{{-- In HTML, not Markdown: a customer could write links in their name. --}}
<p>
<strong>@lang('Shipping Address')</strong><br>
{{ $order->customer->name }}<br>
{{ $address->address_line_1 }}<br>
@if ($address->address_line_2)
{{ $address->address_line_2 }}<br>
@endif
{{ collect(["{$address->zip} {$address->city}", $address->state])->filter()->join(', ') }}<br>
{{ Symfony\Component\Intl\Countries::getName($address->country, app()->getLocale()) }}<br>
{{ $address->phone }}
</p>
