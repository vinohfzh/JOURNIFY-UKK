@props([
    'id' => 'modal',
    'open' => false,
    'tone' => 'info',
    'title' => null,
    'icon' => null,
])

@php
    /*
     | Modal / {primary,danger} — component `Modal`. Width 480, padding 24,
     | gap 16, radius 16, border. Icon chip 40 r-md; head text gap 4;
     | actions right-aligned gap 8. Headings are 16/700, body 13/500 muted.
     */
    $tones = [
        'info' => ['chip' => 'bg-info-bg', 'fg' => 'text-info', 'icon' => 'info'],
        'danger' => ['chip' => 'bg-rev-bg', 'fg' => 'text-rev-fg', 'icon' => 'triangle-alert'],
    ];

    $tone = $tones[$tone] ?? $tones['info'];
@endphp

<div
    id="{{ $id }}"
    @if (! $open) hidden @endif
    class="fixed inset-0 z-50 flex items-center justify-center bg-ink/40 p-4"
    role="dialog"
    aria-modal="true"
    @if ($title) aria-label="{{ $title }}" @endif
>
    <div class="flex w-full max-w-[480px] flex-col gap-4 rounded-lg border border-border bg-surface p-6 shadow-modal">
        <div class="flex w-full items-start gap-3">
            <div @class(['flex size-10 shrink-0 items-center justify-center rounded-md', $tone['chip']])>
                <x-icon :name="$icon ?? $tone['icon']" :size="20" :class="$tone['fg']" />
            </div>
            <div class="flex min-w-0 flex-1 flex-col gap-1">
                @if ($title)
                    <p class="text-16 font-bold text-ink">{{ $title }}</p>
                @endif
                @if (! $slot->isEmpty())
                    <div class="text-13 font-medium text-muted">{{ $slot }}</div>
                @endif
            </div>
        </div>

        @isset($actions)
            <div class="flex w-full flex-wrap items-center justify-end gap-2">{{ $actions }}</div>
        @endisset
    </div>
</div>
