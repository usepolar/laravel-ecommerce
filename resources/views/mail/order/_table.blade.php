{{-- In HTML too, so that a name can have any character. --}}
<div class="table">
<table>
<thead>
<tr>
<th align="left">@lang('Product')</th> <th align="right">@lang('Total')</th>
</tr>
</thead>
<tbody>
@foreach ($order->items as $item)
<tr>
<td align="left">{{ $item->name }}<br>
<small>{{ $item->quantity }} &times; {{ format_price($item->unit_price) }}</small></td> <td align="right">{{ format_price($item->total) }}</td>
</tr>
@endforeach
<tr>
<td align="left">@lang('Subtotal')</td> <td align="right">{{ format_price($order->items_total) }}</td>
</tr>
<tr>
<td align="left">@lang('Shipping')</td> <td align="right">{{ $order->adjustments_total ? format_price($order->adjustments_total) : __('Free') }}</td>
</tr>
<tr>
<td align="left"><strong>@lang('Total')</strong></td> <td align="right"><strong>{{ format_price($order->total) }}</strong></td>
</tr>
</tbody>
</table>
</div>
