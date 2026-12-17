@props([
    'role' => 'guru',
    'active' => 1,
])

@php
    /*
     | Bottom Navigation / {guru,kurikulum,tu} / {1,2,3} — component
     | `Bottom Navigation`. Height 64, surface, border-top only. The design's
     | nav carries no elevation, so no shadow is applied here.
     | Tab: icon 22 + label 12 + 24x3 active bar (r-pill).
     | Labels are the shortened mobile forms used in the design.
     */
    $roles = [
        'guru' => [
            ['label' => 'Dasbor', 'route' => 'guru.dashboard', 'icon' => 'layout-dashboard'],
            ['label' => 'Buat Jurnal', 'route' => 'guru.journals.create', 'icon' => 'clipboard-pen-line'],
            ['label' => 'Riwayat', 'route' => 'guru.journals.index', 'icon' => 'history'],
        ],
        'kurikulum' => [
            ['label' => 'Dasbor', 'route' => 'kurikulum.dashboard', 'icon' => 'layout-dashboard'],
            ['label' => 'Verifikasi', 'route' => 'kurikulum.verification.index', 'icon' => 'clipboard-pen-line'],
            ['label' => 'Rekap', 'route' => 'kurikulum.reports.index', 'icon' => 'history'],
        ],
        'tu' => [
            ['label' => 'Dasbor', 'route' => 'tu.dashboard', 'icon' => 'layout-dashboard'],
            ['label' => 'Arsip', 'route' => 'tu.archive.index', 'icon' => 'clipboard-pen-line'],
            ['label' => 'Laporan', 'route' => 'tu.reports.index', 'icon' => 'history'],
        ],
    ];

    $items = $roles[$role] ?? $roles['guru'];
@endphp

{{--
 | PHASE 3 — laid out as a flow item (see layouts/app) rather than a `fixed`
 | overlay, so it never covers page content. `sticky` keeps it visible.
 --}}
<nav {{ $attributes->class(['z-30 flex h-16 w-full shrink-0 border-t border-border bg-surface lg:hidden']) }}>
    @foreach ($items as $index => $item)
        @php $isActive = ($active === $index + 1); @endphp
        <a
            href="{{ Route::has($item['route']) ? route($item['route']) : '#' }}"
            @if ($isActive) aria-current="page" @endif
            class="flex flex-1 flex-col items-center justify-center gap-0.5"
        >
            <x-icon :name="$item['icon']" :size="22" :class="$isActive ? 'text-primary' : 'text-subtle'" />
            <span @class(['text-12', 'font-bold text-primary' => $isActive, 'font-semibold text-subtle' => ! $isActive])>
                {{ $item['label'] }}
            </span>
            @if ($isActive)
                <span class="h-[3px] w-6 rounded-pill bg-primary"></span>
            @endif
        </a>
    @endforeach
</nav>
