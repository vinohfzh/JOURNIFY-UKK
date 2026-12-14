@php
    /*
     | PHASE 1 foundation shell. The Guru Dashboard content (hero, stat row,
     | journal table, progress card) is built in PHASE 3 from frame `ftW0c`.
     | This file currently proves the layout shell, navigation and tokens.
     */
@endphp

<x-layouts.app role="guru" :active-nav="1" title="Dasbor Guru">
    <x-page-header
        title="Dasbor Guru"
        subtitle="Ringkasan jurnal mengajar Anda — Desember 2026"
    />

    <x-loading-state variant="block" label="Dasbor Guru sedang disiapkan…" />
</x-layouts.app>
