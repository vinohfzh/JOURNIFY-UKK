@props([
    'variant' => 'success',
    'title' => null,
    'body' => null,
])

@php
    /*
     | Toast / {success,error,info} — component `Toast`. Width 360,
     | padding 12, gap 10, radius 12, border. Icon 18, title 13/700,
     | body 12/500 muted, close 16 subtle.
     */
    $variants = [
        'success' => ['icon' => 'circle-check', 'fg' => 'text-success', 'title' => 'Berhasil'],
        'error' => ['icon' => 'circle-alert', 'fg' => 'text-rev-fg', 'title' => 'Aksi gagal'],
        'info' => ['icon' => 'info', 'fg' => 'text-info', 'title' => 'Pembaruan'],
    ];

    $config = $variants[$variant] ?? $variants['success'];
@endphp

<div {{ $attributes->class(['flex w-full max-w-[360px] items-center gap-2.5 rounded-md border border-border bg-surface p-3']) }} role="status">
    <x-icon :name="$config['icon']" :size="18" class="shrink-0 {{ $config['fg'] }}" />

    <div class="flex min-w-0 flex-1 flex-col gap-0.5">
        <p class="text-13 font-bold text-ink">{{ $title ?? $config['title'] }}</p>
        @if ($body)
            <p class="text-12 font-medium text-muted">{{ $body }}</p>
        @endif
    </div>

    <x-icon name="x" :size="16" class="shrink-0 text-subtle" />
</div>
