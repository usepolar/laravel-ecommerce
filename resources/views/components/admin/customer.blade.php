@props(['order'])

<div class="flex min-w-0 items-center gap-3">
    <flux:avatar
        size="sm"
        color="auto"
        class="shrink-0"
        :name="$order->customer?->name"
    />
    <div class="min-w-0">
        <div class="truncate font-medium text-zinc-800 dark:text-white">{{ $order->customer?->name }}</div>
        <div class="truncate text-xs text-zinc-500 dark:text-zinc-400">{{ $slot }}</div>
    </div>
</div>
