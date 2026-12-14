@props([
    'title' => null,
    'subtitle' => null,
])

{{--
 | Card Header — component `Card Header`. Bottom border, gap 12, title 16/700,
 | subtitle 12/500 muted, optional trailing action via the `action` slot.
--}}
<div {{ $attributes->class(['flex flex-wrap items-center gap-3 border-b border-border pb-3.5']) }}>
    <div class="flex min-w-0 flex-1 flex-col gap-0.5">
        @if ($title)
            <h2 class="text-16 font-bold text-ink">{{ $title }}</h2>
        @endif
        @if ($subtitle)
            <p class="text-12 font-medium text-muted">{{ $subtitle }}</p>
        @endif
    </div>

    @isset($action)
        <div class="flex shrink-0 items-center gap-2">{{ $action }}</div>
    @endisset
</div>
