@props([
    'variant' => 'empty',
    'title' => null,
    'body' => null,
])

@php
    /*
     | Empty State / {empty,no-results,error} — component `Empty State`.
     | Padding 40, gap 8, surface-2 fill, icon chip 56 (pill),
     | title 16/700, body 13/500 muted, action 44 high.
     */
    $variants = [
        'empty' => ['icon' => 'file-text', 'chip' => 'bg-info-bg', 'fg' => 'text-info'],
        'no-results' => ['icon' => 'search', 'chip' => 'bg-info-bg', 'fg' => 'text-info'],
        'error' => ['icon' => 'triangle-alert', 'chip' => 'bg-rev-bg', 'fg' => 'text-rev-fg'],
    ];

    $config = $variants[$variant] ?? $variants['empty'];

    $defaults = [
        'empty' => ['Belum ada jurnal', 'Jurnal yang Anda buat akan muncul di sini.'],
        'no-results' => ['Tidak ada hasil untuk filter ini', 'Ubah kata kunci atau hapus filter aktif, lalu coba lagi.'],
        'error' => ['Gagal memuat data', 'Periksa koneksi Anda, lalu muat ulang halaman ini.'],
    ];

    $heading = $title ?? $defaults[$variant][0];
    $description = $body ?? $defaults[$variant][1];
@endphp

<div {{ $attributes->class(['flex w-full flex-col items-center gap-2 rounded-md bg-surface-2 p-10 text-center']) }}>
    <div @class(['flex size-14 items-center justify-center rounded-pill', $config['chip']])>
        <x-icon :name="$config['icon']" :size="24" :class="$config['fg']" />
    </div>
    <p class="text-16 font-bold text-ink">{{ $heading }}</p>
    <p class="max-w-md text-13 font-medium text-muted">{{ $description }}</p>

    @if (! $slot->isEmpty())
        <div class="mt-2 flex items-center gap-2">{{ $slot }}</div>
    @endif
</div>
