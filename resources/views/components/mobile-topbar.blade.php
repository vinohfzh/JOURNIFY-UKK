@props([
    'role' => 'guru',
])

@php
    /*
     | Mobile Topbar / {guru,kurikulum,tu} — component `Mobile Topbar`.
     | Height 56, padding 0/16, gap 12. Brand tile 28 (primary, r-sm),
     | wordmark 16/800, role chip 22 high, bell 36, avatar 32.
     */
    $roles = [
        'guru' => ['label' => 'GURU', 'initials' => 'RW'],
        'kurikulum' => ['label' => 'KURIKULUM', 'initials' => 'BS'],
        'tu' => ['label' => 'TATA USAHA', 'initials' => 'SR'],
    ];

    $config = $roles[$role] ?? $roles['guru'];
@endphp

<header {{ $attributes->class(['flex h-14 shrink-0 items-center gap-3 border-b border-border bg-surface px-4 lg:hidden']) }}>
    <div class="flex min-w-0 flex-1 items-center gap-2">
        <div class="flex size-7 shrink-0 items-center justify-center rounded-sm bg-primary">
            <x-icon name="book-open-check" :size="16" class="text-white" />
        </div>
        <span class="text-16 font-extrabold text-ink">JOURNIFY</span>
        <span class="flex h-[22px] items-center rounded-pill bg-info-bg px-2 text-12 font-bold text-info">
            {{ $config['label'] }}
        </span>
    </div>

    <div class="flex shrink-0 items-center gap-1.5">
        <button type="button" class="flex size-9 items-center justify-center rounded-sm transition-colors hover:bg-surface-2" aria-label="Notifikasi">
            <x-icon name="bell" :size="20" class="text-ink-2" />
        </button>
        <div class="flex size-8 items-center justify-center rounded-pill bg-primary">
            <span class="text-12 font-extrabold text-white">{{ $config['initials'] }}</span>
        </div>
    </div>
</header>
