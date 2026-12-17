@props([
    'summary' => null,
    'note' => null,
    'current' => 1,
    'pages' => [1, 2, 3],
    'prevUrl' => null,
    'nextUrl' => null,
    'pageUrls' => [],
])

@php
    /*
     | Pagination — component `Pagination` on the Design System page. Two states:
     |
     |  * one page of results  -> Summary + Page Note (no pager), matching the
     |    `Pagination` instance in the Riwayat Jurnal desktop frame
     |    ("Desember 2026 · semua jurnal ditampilkan").
     |  * more than one page   -> Summary + Pager. Prev/Next are the `outline`
     |    button variant (see refs `JaCDe`/`bRuxy`); the current page is
     |    primary-filled, the others carry a border.
     |
     | `pageUrls` maps page number -> URL. A page without a URL renders as a
     | non-interactive span, so the component never emits a dead `href="#"`.
     */
    $hasPager = count($pages) > 1 || $prevUrl || $nextUrl;
@endphp

<div {{ $attributes->class(['flex flex-wrap items-center gap-4']) }}>
    @if ($summary)
        <span class="min-w-0 flex-1 text-13 font-medium text-muted">{{ $summary }}</span>
    @endif

    @if ($hasPager)
        <div class="flex shrink-0 items-center gap-2">
            @if ($prevUrl)
                <x-button variant="outline" size="sm" :href="$prevUrl">Sebelumnya</x-button>
            @else
                <x-button variant="outline" size="sm" disabled>Sebelumnya</x-button>
            @endif

            @foreach ($pages as $page)
                @php $pageUrl = $pageUrls[$page] ?? null; @endphp
                @if ($pageUrl)
                    <a
                        href="{{ $pageUrl }}"
                        @if ($page === $current) aria-current="page" @endif
                        @class([
                            'flex size-9 items-center justify-center rounded-sm text-13 font-bold',
                            'bg-primary text-white' => $page === $current,
                            'border border-border text-ink-2 hover:border-primary' => $page !== $current,
                        ])
                    >{{ $page }}</a>
                @else
                    <span
                        aria-hidden="true"
                        @class([
                            'flex size-9 items-center justify-center rounded-sm text-13 font-bold',
                            'bg-primary text-white' => $page === $current,
                            'border border-border text-ink-2' => $page !== $current,
                        ])
                    >{{ $page }}</span>
                @endif
            @endforeach

            @if ($nextUrl)
                <x-button variant="outline" size="sm" :href="$nextUrl">Berikutnya</x-button>
            @else
                <x-button variant="outline" size="sm" disabled>Berikutnya</x-button>
            @endif
        </div>
    @elseif ($note)
        <span class="shrink-0 text-12 font-medium text-subtle">{{ $note }}</span>
    @endif
</div>
