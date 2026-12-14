@props([
    'padding' => true,
])

{{--
 | Card — surface container. Radius 16 (r-lg), border, optional padding.
 | Standalone (not from a named component) so screens can compose the
 | Card Header / table / panel patterns inside it.
--}}
<div {{ $attributes->class(['flex flex-col gap-4 rounded-lg border border-border bg-surface', 'p-5' => $padding]) }}>
    {{ $slot }}
</div>
