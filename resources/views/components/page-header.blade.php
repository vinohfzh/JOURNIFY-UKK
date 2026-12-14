@props([
    'title',
    'subtitle' => null,
])

{{--
 | Page Header — used at the head of every screen. Title 28/800 (display),
 | supporting text 14/500 muted, optional action slot on the trailing edge.
--}}
<div {{ $attributes->class(['flex flex-wrap items-start justify-between gap-4']) }}>
    <div class="flex min-w-0 flex-col gap-1">
        <h1 class="text-22 font-extrabold text-ink lg:text-28">{{ $title }}</h1>
        @if ($subtitle)
            <p class="text-14 font-medium text-muted">{{ $subtitle }}</p>
        @endif
    </div>

    @if (! $slot->isEmpty())
        <div class="flex shrink-0 flex-wrap items-center gap-2">{{ $slot }}</div>
    @endif
</div>
