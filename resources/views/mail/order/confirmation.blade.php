<x-mail::message>
<h1>{{ __('Hi :name', ['name' => $order->customer->name]) }},</h1>

@lang('Thank you for your order. We have received the payment and are preparing it.')

<x-mail::panel>
@lang('Order code'): **{{ $order->code }}**
</x-mail::panel>

<x-mail::panel>
@include('ecommerce::mail.order._address')
</x-mail::panel>

@include('ecommerce::mail.order._table')

@include('ecommerce::mail.order._contact')

@lang('Thanks'),<br>
{{ config('app.name') }}
</x-mail::message>
