@props([
    'interactive' => false,
])

{{--
 | Table data row — component `Table Row`. Height 64 (2-line cells),
 | border bottom, cells padding 0/12, text 13/500 ink-2.
--}}
<div
    {{ $attributes->class([
        'flex min-h-16 w-full items-center border-b border-border last:border-b-0',
        'transition-colors hover:bg-surface-2' => $interactive,
    ]) }}
>
    {{ $slot }}
</div>
