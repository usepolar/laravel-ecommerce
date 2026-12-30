@props(['label', 'filter', 'model'])

@php
    $values = $filter->values + ['op' => 'last', 'amount' => 30, 'unit' => 'days', 'from' => '', 'to' => ''];
@endphp

<x-ecommerce::admin.filter :$label :value="$filter->label()" clear="$set('{{ $model }}', [])" panel>
    <form
        wire:key="{{ $model }}-{{ md5(json_encode($filter->values)) }}"
        x-data="@js($values)"
        x-on:submit.prevent="
            $wire.set('{{ $model }}', { op, amount, unit, from, to });
            $el.closest('[popover]').hidePopover();
            $el.closest('ui-dropdown').querySelector('button').focus();
        "
        class="flex flex-col gap-3"
    >
        <flux:heading>{{ $label }}</flux:heading>
        <flux:select x-model="op" size="sm" :aria-label="__('Condition')">
            <option value="last">{{ __('is in the last') }}</option>
            <option value="equal">{{ __('is equal to') }}</option>
            <option value="between">{{ __('is between') }}</option>
            <option value="after">{{ __('is on or after') }}</option>
            <option value="before">{{ __('is on or before') }}</option>
        </flux:select>
        <div x-show="op === 'last'" class="flex gap-2">
            <div class="w-24 shrink-0">
                <flux:input type="number" min="1" max="999" size="sm" x-model="amount" x-bind:required="op === 'last'" x-bind:disabled="op !== 'last'" :aria-label="__('Quantity')" />
            </div>
            <flux:select x-model="unit" size="sm" :aria-label="__('Unit')">
                <option value="days">{{ __('days') }}</option>
                <option value="months">{{ __('months') }}</option>
                <option value="years">{{ __('years') }}</option>
            </flux:select>
        </div>
        <div x-show="op !== 'last'" x-cloak class="flex gap-2">
            <div x-show="['equal', 'between', 'after'].includes(op)" class="min-w-0 flex-1">
                <flux:input type="date" size="sm" x-model="from" x-bind:required="['equal', 'between', 'after'].includes(op)" :aria-label="__('From')" />
            </div>
            <div x-show="['between', 'before'].includes(op)" class="min-w-0 flex-1">
                <flux:input type="date" size="sm" x-model="to" x-bind:required="['between', 'before'].includes(op)" :aria-label="__('To')" />
            </div>
        </div>
        <flux:button type="submit" variant="primary" size="sm">{{ __('Apply') }}</flux:button>
    </form>
</x-ecommerce::admin.filter>
