@props(['status'])

@php
    use Polar\Ecommerce\Enums\OrderStatus;

    $color = match ($status) {
        OrderStatus::Failed => 'red',
        OrderStatus::Succeeded => 'yellow',
        OrderStatus::Shipped => 'blue',
        default => 'zinc',
    };
@endphp

<flux:badge size="sm" :color="$color" {{ $attributes }}>{{ $status->label() }}</flux:badge>
