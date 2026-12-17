@php
    /*
     | PHASE 3 — Buat Jurnal (create mode).
     |
     | The `.pen` file draws `Ftvlb` / `Q19Gy` in its *revision* state; the create
     | and draft modes are defined by the documented specimens
     | "Form State / baru" (`M37e5`) and "Form State / draf" (`co0UM`):
     |
     |   JUDUL HALAMAN : "Buat Jurnal Mengajar"
     |   ALERT         : none
     |   FIELD         : empty
     |   SIMPAN        : Draf
     |   KIRIM         : record created → Menunggu Verifikasi
     */
@endphp

<x-layouts.app role="guru" :active-nav="2" title="Buat Jurnal">
    <a href="{{ route('guru.journals.index') }}" class="flex items-center gap-1.5 text-13 font-bold text-primary hover:text-primary-ink">
        <x-icon name="arrow-left" :size="16" />
        Kembali ke Riwayat Jurnal
    </a>

    <x-page-header title="Buat Jurnal Mengajar" subtitle="Catat kegiatan mengajar hari ini. Simpan sebagai draf atau langsung kirim untuk verifikasi." />

    <x-guru.journal-form
        :journal="null"
        mode="create"
    />
</x-layouts.app>