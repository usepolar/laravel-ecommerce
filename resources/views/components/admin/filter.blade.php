@props(['label', 'value' => null, 'clear', 'panel' => false])

{{-- A button that opens a menu or, with "panel", a form --}}
<flux:button.group>
    <flux:dropdown align="start">
        <flux:button size="sm" variant="filled" icon="plus-circle">
            {{ $label }}@if ($value): <span class="font-semibold">{{ $value }}</span>@endif
        </flux:button>
        @if ($panel)
            <div popover="manual" tabindex="-1" class="w-80 rounded-lg border border-zinc-200 bg-white p-4 shadow-xs not-data-open:hidden dark:border-zinc-600 dark:bg-zinc-700">
                {{ $slot }}
            </div>
        @else
            <flux:menu>{{ $slot }}</flux:menu>
        @endif
    </flux:dropdown>
    @if ($value)
        <flux:button size="sm" variant="filled" icon="x-mark" wire:click="{{ $clear }}" :aria-label="__('Remove the filter').': '.$label" />
    @endif
</flux:button.group>
