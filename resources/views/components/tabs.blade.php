@props([
    'items' => [],
    'active' => 0,
])

@php
    /*
     | Tab / {default,active,disabled} — component `Tab`.
     | Height 38, radius pill, padding 0/14, gap 8. Label 13/700 and a
     | count 12/700. The active tab is primary-filled with white text.
     */
@endphp

<div {{ $attributes->class(['flex flex-wrap items-center gap-2']) }} role="tablist">
    @foreach ($items as $index => $item)
        @php $isActive = ($active === $index); @endphp
        <a
            href="{{ $item['href'] ?? '#' }}"
            role="tab"
            @if ($isActive) aria-selected="true" @endif
            @class([
                'flex h-[38px] items-center gap-2 rounded-pill px-3.5 transition-colors',
                'bg-primary text-white' => $isActive,
                'border border-border bg-surface text-ink-2 hover:border-primary' => ! $isActive,
            ])
        >
            <span class="text-13 font-bold">{{ $item['label'] }}</span>
            @if (isset($item['count']))
                <span @class(['text-12 font-bold', 'text-white/80' => $isActive, 'text-subtle' => ! $isActive])>{{ $item['count'] }}</span>
            @endif
        </a>
    @endforeach
</div>
