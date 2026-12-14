@props([
    'variant' => 'rows',
    'rows' => 4,
    'label' => 'Memuat data…',
])

@php
    /*
     | Loading State / {rows,block} — component `Loading State`.
     | Padding 16, gap 10, surface-2 fill, border-coloured skeletons,
     | label 12/600 subtle. Pulse is disabled under prefers-reduced-motion.
     */
@endphp

<div
    {{ $attributes->class(['flex w-full flex-col gap-2.5 rounded-md bg-surface-2 p-4']) }}
    role="status"
    aria-live="polite"
>
    @if ($variant === 'block')
        <div class="journify-skeleton h-24 w-full"></div>
    @else
        @foreach (range(1, $rows) as $row)
            <div class="journify-skeleton h-5 w-full"></div>
        @endforeach
    @endif

    <span class="text-12 font-semibold text-subtle">{{ $label }}</span>
</div>
