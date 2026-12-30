@props(['label', 'filter', 'model'])

@php
    $values = $filter->values + ['op' => 'between', 'from' => '', 'to' => ''];
    $currency = strtoupper(config('ecommerce.currency'));
@endphp

<x-ecommerce::admin.filter :$label :value="$filter->label()" clear="$set('{{ $model }}', [])" panel>
    <form
        wire:key="{{ $model }}-{{ md5(json_encode($filter->values)) }}"
        x-data="@js($values)"
        x-on:submit.prevent="
            $wire.set('{{ $model }}', { op, from, to });
            $el.closest('[popover]').hidePopover();
            $el.closest('ui-dropdown').querySelector('button').focus();
        "
        class="flex flex-col gap-3"
    >
        <flux:heading>{{ $label }} ({{ $currency }})</flux:heading>
        <flux:select x-model="op" size="sm" :aria-label="__('Condition')">
            <option value="equal">{{ __('is equal to') }}</option>
            <option value="between">{{ __('is between') }}</option>
            <option value="min">{{ __('is at least') }}</option>
            <option value="max">{{ __('is at most') }}</option>
        </flux:select>
        <div class="flex gap-2">
            <div x-show="op !== 'max'" class="min-w-0 flex-1">
                <flux:input type="number" min="0" step="any" size="sm" x-model="from" x-bind:required="op !== 'max'" :aria-label="__('From')" />
            </div>
            <div x-show="['between', 'max'].includes(op)" class="min-w-0 flex-1">
                <flux:input type="number" min="0" step="any" size="sm" x-model="to" x-bind:required="['between', 'max'].includes(op)" :aria-label="__('To')" />
            </div>
        </div>
        <flux:button type="submit" variant="primary" size="sm">{{ __('Apply') }}</flux:button>
    </form>
</x-ecommerce::admin.filter>
