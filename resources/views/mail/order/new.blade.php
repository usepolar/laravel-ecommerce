<x-mail::message>
# @lang('Hello!')

<p>{{ __('You have a new order from :name for :total. Remember to mark it as shipped when you hand it to the courier.', [
    'name' => $order->customer->name,
    'total' => format_price($order->total),
]) }}</p>

<x-mail::panel>
@lang('Code'): **{{ $order->code }}**<br>
@lang('Total'): **{{ format_price($order->total) }}**<br>
@lang('Date'): **{{ $order->date()->format('d-m-Y H:i') }}**
</x-mail::panel>

@include('ecommerce::mail.order._table')

<x-mail::panel>
@include('ecommerce::mail.order._address')
<p><a href="mailto:{{ $order->customer->email }}">{{ $order->customer->email }}</a></p>
</x-mail::panel>

<x-mail::button :url="URL::signedRoute('ecommerce.orders.ship', $order)">
@lang('Mark as shipped')
</x-mail::button>

@if (Gate::has('manage-shop'))
<p style="text-align: center"><a href="{{ route('ecommerce.orders.show', $order) }}">@lang('Manage order')</a></p>
@endif

@lang('Regards'),<br>
{{ config('app.name') }}
</x-mail::message>
