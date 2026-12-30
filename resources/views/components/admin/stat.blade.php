@props(['label', 'icon', 'value', 'change' => null])

<flux:card size="sm" {{ $attributes->class('flex flex-col gap-2') }}>
    <div class="flex items-center justify-between gap-2">
        <flux:text>{{ $label }}</flux:text>
        <flux:icon :name="$icon" variant="mini" class="text-accent-content" />
    </div>
    <flux:heading size="xl" class="tabular-nums">{{ $value }}</flux:heading>
    <div class="flex flex-wrap items-center gap-x-2 text-xs text-zinc-500 dark:text-zinc-400">
        @if ($change !== null)
            <span @class([
                'flex items-center gap-1 font-medium tabular-nums',
                'text-green-600 dark:text-green-400' => $change >= 0,
                'text-red-600 dark:text-red-400' => $change < 0,
            ])>
                <flux:icon :name="$change >= 0 ? 'arrow-trending-up' : 'arrow-trending-down'" variant="micro" />
                {{ abs($change) }} %
            </span>
        @endif
        {{ $slot }}
    </div>
</flux:card>
