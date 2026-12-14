@props([
    'width' => null,
    'grow' => false,
    'align' => 'left',
    'stack' => false,
])

@php
    /* Table data cell — text 13/500 ink-2, padding 0/12. `stack` renders the
       two-line pattern (primary + secondary) used by the Guru · Mapel column. */
    $layout = $stack
        ? 'flex-col items-start justify-center gap-px'
        : 'items-center';

    $justify = $align === 'right' ? 'justify-end' : '';

    $classes = 'flex px-3 text-13 font-medium text-ink-2 '
        .($grow ? 'min-w-0 flex-1 ' : 'shrink-0 ')
        .$layout.' '.$justify;
@endphp

<div @if ($width) style="width: {{ $width }}" @endif {{ $attributes->class($classes) }}>
    {{ $slot }}
</div>
