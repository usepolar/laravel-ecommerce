<x-mail::message>
<h1>{{ __('Hi :name', ['name' => $order->customer->name]) }},</h1>

@lang('Your order :code has been shipped. Below you will find the shipping information.', ['code' => $order->code])

@if ($order->tracking_number)
<x-mail::panel>
@lang('Tracking number'): **{{ $order->tracking_number }}**
</x-mail::panel>
@endif

<x-mail::panel>
@include('ecommerce::mail.order._address')
</x-mail::panel>

@include('ecommerce::mail.order._table')

@include('ecommerce::mail.order._contact')

@lang('Thanks'),<br>
{{ config('app.name') }}
</x-mail::message>
