@props(['item', 'alt' => ''])

{{-- The background shows if there is no image. --}}
<div {{ $attributes->class('aspect-square overflow-hidden rounded-xs bg-zinc-200 dark:bg-zinc-600') }}>
    @if ($thumbnail = $item->productThumbnail())
        <img src="{{ $thumbnail }}" alt="{{ $alt }}" loading="lazy" class="size-full object-cover">
    @endif
</div>
