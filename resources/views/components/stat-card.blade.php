@props([
    'icon' => 'file-text',
    'label',
    'value',
    'hint' => null,
    'tone' => 'default',
    'href' => null,
])

@php
    /*
     | Stat Card / {interactive} — component `Stat Card`. Radius 16 (r-lg),
     | padding 20, gap 12. Icon chip 32 with chevron when interactive,
     | value 28/800, label 13/500, hint 12/500 muted.
     */
    $tones = [
        'default' => ['chip' => 'bg-draf-bg', 'fg' => 'text-draf-fg'],
        'waiting' => ['chip' => 'bg-wait-bg', 'fg' => 'text-wait-fg'],
        'revision' => ['chip' => 'bg-rev-bg', 'fg' => 'text-rev-fg'],
        'verified' => ['chip' => 'bg-ver-bg', 'fg' => 'text-ver-fg'],
        'info' => ['chip' => 'bg-info-bg', 'fg' => 'text-info'],
    ];

    $tone = $tones[$tone] ?? $tones['default'];

    $classes = 'flex flex-1 basis-[220px] flex-col gap-3 rounded-lg border border-border bg-surface p-5 '
        .($href ? 'transition-colors hover:border-primary' : '');
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>
        <div class="flex w-full items-center gap-2">
            <div @class(['flex size-8 shrink-0 items-center justify-center rounded-btn', $tone['chip']])>
                <x-icon :name="$icon" :size="16" :class="$tone['fg']" />
            </div>
            <span class="flex-1 truncate text-13 font-medium text-ink-2">{{ $label }}</span>
            {{-- `Stat Card / true` draws a trailing diagonal arrow, not the
                 horizontal one, to signal "opens another view". --}}
            <x-icon name="arrow-up-right" :size="16" class="shrink-0 text-subtle" />
        </div>

        <p class="text-28 font-extrabold text-ink">{{ $value }}</p>

        @if ($hint)
            <p class="text-12 font-medium text-muted">{{ $hint }}</p>
        @endif
    </a>
@else
    <div {{ $attributes->class($classes) }}>
        <div class="flex w-full items-center gap-2">
            <div @class(['flex size-8 shrink-0 items-center justify-center rounded-btn', $tone['chip']])>
                <x-icon :name="$icon" :size="16" :class="$tone['fg']" />
            </div>
            <span class="flex-1 truncate text-13 font-medium text-ink-2">{{ $label }}</span>
        </div>

        <p class="text-28 font-extrabold text-ink">{{ $value }}</p>

        @if ($hint)
            <p class="text-12 font-medium text-muted">{{ $hint }}</p>
        @endif
    </div>
@endif