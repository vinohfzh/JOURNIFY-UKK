@props([
    'role' => 'guru',
])

@php
    /*
     | Topbar / {guru,kurikulum,tu} — component `Topbar`. Height 64, padding 0/24,
     | surface fill, border-bottom. Context text 13/600 subtle on the left;
     | bell 40, 1px divider, role chip (28 high, pill, info-bg) on the right.
     */
    $roles = [
        'guru' => ['label' => 'Guru', 'icon' => 'graduation-cap'],
        'kurikulum' => ['label' => 'Kurikulum', 'icon' => 'shield-check'],
        'tu' => ['label' => 'Tata Usaha', 'icon' => 'folder-check'],
    ];

    $config = $roles[$role] ?? $roles['guru'];
@endphp

<header {{ $attributes->class(['hidden h-16 shrink-0 items-center gap-3 border-b border-border bg-surface px-6 lg:flex']) }}>
    <span class="flex-1 truncate text-13 font-semibold text-subtle">JOURNIFY · EdTech</span>

    <div class="flex items-center gap-2">
        <button type="button" class="flex size-10 items-center justify-center rounded-btn transition-colors hover:bg-surface-2" aria-label="Notifikasi">
            <x-icon name="bell" :size="20" class="text-ink-2" />
        </button>

        <div class="h-6 w-px bg-border" aria-hidden="true"></div>

        <span class="flex h-7 items-center gap-1.5 rounded-pill bg-info-bg px-2.5">
            <x-icon :name="$config['icon']" :size="14" class="text-info" />
            <span class="text-12 font-bold text-info">{{ $config['label'] }}</span>
        </span>
    </div>
</header>
