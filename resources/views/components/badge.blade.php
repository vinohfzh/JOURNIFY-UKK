@props([
    'status' => 'draf',
    'icon' => true,
])

@php
    /*
     | Badge / {draf,waiting,revision,resubmitted,verified} — component
     | `Badge Status`. Height 26, radius pill, padding 0/10, gap 6,
     | label 12px weight 700, icon 14.
     */
    $map = [
        'draf' => ['label' => 'Draf', 'icon' => 'file-pen', 'bg' => 'bg-draf-bg', 'fg' => 'text-draf-fg'],
        'waiting' => ['label' => 'Menunggu Verifikasi', 'icon' => 'clock-4', 'bg' => 'bg-wait-bg', 'fg' => 'text-wait-fg'],
        'revision' => ['label' => 'Perlu Revisi', 'icon' => 'circle-alert', 'bg' => 'bg-rev-bg', 'fg' => 'text-rev-fg'],
        'resubmitted' => ['label' => 'Dikirim Ulang', 'icon' => 'rotate-ccw', 'bg' => 'bg-resub-bg', 'fg' => 'text-resub-fg'],
        'verified' => ['label' => 'Terverifikasi', 'icon' => 'badge-check', 'bg' => 'bg-ver-bg', 'fg' => 'text-ver-fg'],
    ];

    $badge = $map[$status] ?? $map['draf'];
@endphp

<span {{ $attributes->class(['inline-flex h-[26px] shrink-0 items-center gap-1.5 rounded-pill px-2.5 text-12 font-bold whitespace-nowrap', $badge['bg'], $badge['fg']]) }}>
    @if ($icon)
        <x-icon :name="$badge['icon']" :size="14" />
    @endif
    {{ $slot->isEmpty() ? $badge['label'] : $slot }}
</span>
