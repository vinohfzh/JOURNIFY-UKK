@props([
    'date' => null,
    'greeting' => null,
    'summary' => null,
    'meta' => null,
    'metaLabel' => null,
])

{{--
 | Hero — the gradient greeting panel (frame `Mk1uz`). Radius 16, padding 28,
 | gap 24, primary->secondary linear gradient. Date 12/700 white/80,
 | greeting 28/800 white, summary 14/500 white/85. Optional CTA and
 | a meta block (label + value) on the trailing edge.
--}}
<div {{ $attributes->class(['relative flex flex-col gap-6 overflow-hidden rounded-lg bg-gradient-to-br from-primary to-secondary p-7 lg:flex-row lg:items-center']) }}>
    <div class="flex min-w-0 flex-1 flex-col gap-2">
        @if ($date)
            <p class="text-12 font-bold tracking-wide text-white/80 uppercase">{{ $date }}</p>
        @endif

        @if ($greeting)
            <h2 class="text-22 font-extrabold text-white lg:text-28">{{ $greeting }}</h2>
        @endif

        @if ($summary)
            <p class="max-w-2xl text-14 font-medium text-white/85">{{ $summary }}</p>
        @endif

        @if (! $slot->isEmpty())
            <div class="mt-2 flex flex-wrap items-center gap-2">{{ $slot }}</div>
        @endif
    </div>

    @if ($meta)
        <div class="flex shrink-0 flex-col gap-1 rounded-md bg-white/10 p-4 lg:min-w-[200px]">
            @if ($metaLabel)
                <p class="text-12 font-bold tracking-wide text-white/80 uppercase">{{ $metaLabel }}</p>
            @endif
            <p class="text-20 font-extrabold text-white">{{ $meta }}</p>
        </div>
    @endif
</div>
