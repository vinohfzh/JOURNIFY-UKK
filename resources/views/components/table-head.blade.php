@props([])

{{--
 | Table head band — component `Table Header`. Height 44, surface-2 fill,
 | border bottom, cells padding 0/12, label 12/700 muted uppercase.
--}}
<div {{ $attributes->class(['flex h-11 w-full items-center border-b border-border bg-surface-2']) }}>
    {{ $slot }}
</div>
