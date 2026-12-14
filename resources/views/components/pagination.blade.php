@props([
    'summary' => null,
    'current' => 1,
    'pages' => [1, 2, 3],
    'prevUrl' => null,
    'nextUrl' => null,
])

@php
    /*
     | Pagination — component `Pagination`. Summary 13/500 muted on the left
     | (fill_container), pager gap 8 on the right. Page button 36x36 r-sm;
     | the current page is primary-filled, others carry a border.
     */
@endphp

<div {{ $attributes->class(['flex flex-wrap items-center gap-4']) }}>
    @if ($summary)
        <span class="min-w-0 flex-1 text-13 font-medium text-muted">{{ $summary }}</span>
    @endif

    <div class="flex shrink-0 items-center gap-2">
        @if ($prevUrl)
            <x-button variant="secondary" size="sm" :href="$prevUrl">Sebelumnya</x-button>
        @else
            <x-button variant="secondary" size="sm" disabled>Sebelumnya</x-button>
        @endif

        @foreach ($pages as $page)
            <a
                href="#"
                @if ($page === $current) aria-current="page" @endif
                @class([
                    'flex size-9 items-center justify-center rounded-sm text-13 font-bold',
                    'bg-primary text-white' => $page === $current,
                    'border border-border text-ink-2 hover:border-primary' => $page !== $current,
                ])
            >{{ $page }}</a>
        @endforeach

        @if ($nextUrl)
            <x-button variant="secondary" size="sm" :href="$nextUrl">Berikutnya</x-button>
        @else
            <x-button variant="secondary" size="sm" disabled>Berikutnya</x-button>
        @endif
    </div>
</div>