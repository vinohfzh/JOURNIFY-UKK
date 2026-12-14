@props([
    'width' => null,
    'grow' => false,
    'align' => 'left',
])

@php
    /* Table header cell — label 12/700 muted uppercase, padding 0/12. */
    $alignClass = match ($align) {
        'right' => 'text-right',
        'center' => 'text-center',
        default => 'text-left',
    };

    $classes = 'px-3 text-12 font-bold tracking-wide text-muted uppercase whitespace-nowrap '
        .($grow ? 'min-w-0 flex-1 ' : 'shrink-0 ')
        .$alignClass;
@endphp

<div @if ($width) style="width: {{ $width }}" @endif {{ $attributes->class($classes) }}>
    {{ $slot }}
</div>
