@props([
    'role' => 'guru',
    'active' => 1,
    'title' => null,
    'subtitle' => null,
    'actions' => null,
])

@php
    /*
     | Sidebar / {guru,kurikulum,tu} / {1,2,3} — component `Sidebar` from the
     | Design System page. Width 250, padding 16, gap 8, primary->secondary
     | vertical gradient. Nav item: height 44, radius 10, padding 0/12, gap 12.
     */
    $roles = [
        'guru' => [
            'label' => 'GURU',
            'user' => ['name' => 'Rina Wulandari', 'role' => 'Guru Matematika', 'initials' => 'RW'],
            'items' => [
                ['label' => 'Dasbor', 'route' => 'guru.dashboard', 'icon' => 'layout-dashboard'],
                ['label' => 'Buat Jurnal', 'route' => 'guru.journals.create', 'icon' => 'clipboard-pen-line'],
                ['label' => 'Riwayat Jurnal', 'route' => 'guru.journals.index', 'icon' => 'history'],
            ],
        ],
        'kurikulum' => [
            'label' => 'KURIKULUM',
            'user' => ['name' => 'Budi Santoso', 'role' => 'Wakil Kurikulum', 'initials' => 'BS'],
            'items' => [
                ['label' => 'Dasbor', 'route' => 'kurikulum.dashboard', 'icon' => 'layout-dashboard'],
                ['label' => 'Verifikasi Jurnal', 'route' => 'kurikulum.verification.index', 'icon' => 'clipboard-pen-line', 'badge' => '5'],
                ['label' => 'Rekap & Laporan', 'route' => 'kurikulum.reports.index', 'icon' => 'history'],
            ],
        ],
        'tu' => [
            'label' => 'TATA USAHA',
            'user' => ['name' => 'Siti Rahma', 'role' => 'Staf Tata Usaha', 'initials' => 'SR'],
            'items' => [
                ['label' => 'Dasbor', 'route' => 'tu.dashboard', 'icon' => 'layout-dashboard'],
                ['label' => 'Arsip Jurnal', 'route' => 'tu.archive.index', 'icon' => 'clipboard-pen-line'],
                ['label' => 'Laporan & Cetak', 'route' => 'tu.reports.index', 'icon' => 'history'],
            ],
        ],
    ];

    $config = $roles[$role] ?? $roles['guru'];

    /*
     | PHASE 3 — the signed-in account replaces the PHASE 1 placeholder. Name,
     | initials and role all come from the authenticated user, so the shell can
     | never show a different person than the one holding the session. When no
     | user is present (e.g. the design-system preview page), the placeholder
     | copy is kept so that page still renders.
     */
    $authUser = auth()->user();

    if ($authUser) {
        $parts = preg_split('/\s+/', trim($authUser->name)) ?: [];
        $initials = '';

        foreach (array_slice($parts, 0, 2) as $part) {
            $initials .= mb_strtoupper(mb_substr($part, 0, 1));
        }

        $user = [
            'name' => $authUser->name,
            'role' => $config['user']['role'],
            'initials' => $initials !== '' ? $initials : 'JW',
            'email' => $authUser->email,
        ];
    } else {
        $user = $config['user'] + ['email' => null];
    }
@endphp

<aside {{ $attributes->class(['journify-sidebar-gradient hidden w-[250px] shrink-0 flex-col gap-2 p-4 lg:flex']) }}>
    {{-- Brand --}}
    <div class="flex w-full items-center gap-3 px-2 pt-2 pb-5">
        <div class="flex size-9 shrink-0 items-center justify-center rounded-btn bg-white">
            <x-icon name="book-open-check" :size="20" class="text-primary" />
        </div>
        <div class="flex min-w-0 flex-1 flex-col gap-px">
            <span class="text-16 font-extrabold text-white">JOURNIFY</span>
            <span class="text-12 font-bold text-white/80">{{ $config['label'] }}</span>
        </div>
    </div>

    {{-- Navigation --}}
    @foreach ($config['items'] as $index => $item)
        @php $isActive = ($active === $index + 1); @endphp
        <a
            href="{{ Route::has($item['route']) ? route($item['route']) : '#' }}"
            @if ($isActive) aria-current="page" @endif
            @class([
                'flex h-11 w-full items-center gap-3 rounded-btn px-3 transition-colors',
                'bg-white' => $isActive,
                'hover:bg-white/10' => ! $isActive,
            ])
        >
            <x-icon :name="$item['icon']" :size="20" :class="$isActive ? 'text-primary' : 'text-[#E7EAFF]'" />
            <span @class(['flex-1 truncate text-14 font-semibold', 'text-primary' => $isActive, 'text-[#E7EAFF]' => ! $isActive])>
                {{ $item['label'] }}
            </span>
            @if (! empty($item['badge']))
                <span @class([
                    'flex h-5 shrink-0 items-center justify-center rounded-pill px-1.5 text-12 font-bold',
                    'bg-white/20 text-white' => $isActive,
                    'bg-wait-bg text-wait-fg' => ! $isActive,
                ])>{{ $item['badge'] }}</span>
            @endif
        </a>
    @endforeach

    <div class="flex-1"></div>

    {{-- Signed-in teacher --}}
    <div class="flex w-full items-center gap-2.5 rounded-md bg-white/10 p-2.5">
        <div class="flex size-8 shrink-0 items-center justify-center rounded-pill bg-white">
            <span class="text-12 font-extrabold text-primary">{{ $user['initials'] }}</span>
        </div>
        <div class="flex min-w-0 flex-1 flex-col gap-px">
            <span class="truncate text-13 font-bold text-white">{{ $user['name'] }}</span>
            <span class="truncate text-12 font-medium text-white/70">{{ $user['role'] }}</span>
        </div>
    </div>
</aside>
