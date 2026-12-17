@props([
    'variant' => 'info',
    'title' => null,
    'icon' => null,
])

@php
    /*
     | Alert / {info,warning,revision,success} — component `Alert`.
     | Padding 16 (sp-4), gap 12, radius 12 (r-md), icon 20,
     | title + body 13px (700 / 500).
     */
    $map = [
        'info' => ['icon' => 'info', 'bg' => 'bg-info-bg', 'fg' => 'text-info'],
        'warning' => ['icon' => 'clock-4', 'bg' => 'bg-wait-bg', 'fg' => 'text-wait-fg'],
        'revision' => ['icon' => 'circle-alert', 'bg' => 'bg-rev-bg', 'fg' => 'text-rev-fg'],
        'success' => ['icon' => 'circle-check', 'bg' => 'bg-ver-bg', 'fg' => 'text-success'],

        /*
         | PHASE 2 — `Alert / error` in the auth frames is the same token pair
         | as `revision` (rev-bg / rev-fg, circle-alert). It is registered as a
         | separate key because the auth and journal vocabularies name the
         | state differently even though they render identically.
         */
        'error' => ['icon' => 'circle-alert', 'bg' => 'bg-rev-bg', 'fg' => 'text-rev-fg'],
    ];

    $alert = $map[$variant] ?? $map['info'];
@endphp

<div {{ $attributes->class(['flex gap-3 rounded-md p-4', $alert['bg']]) }}>
    <x-icon :name="$icon ?? $alert['icon']" :size="20" class="mt-0.5 shrink-0 {{ $alert['fg'] }}" />
    <div class="flex min-w-0 flex-1 flex-col gap-0.5 text-13 {{ $alert['fg'] }}">
        @if ($title)
            <p class="font-bold">{{ $title }}</p>
        @endif
        @if (! $slot->isEmpty())
            <div class="font-medium">{{ $slot }}</div>
        @endif
    </div>
</div>
