@php
    /*
     | PHASE 3 — Buat Jurnal, edit modes.
     |
     | Three of the design's form states share this screen:
     |
     |   draf     → "Lanjutkan Draf Jurnal"   (specimen `co0UM`)
     |              alert: none · actions: Simpan sebagai Draf / Kirim untuk Verifikasi
     |   revisi   → "Perbaiki Jurnal"         (frame `Ftvlb`, specimen `oyBCc`)
     |              alert: mandatory revision note + reviewer + date
     |              actions: Simpan perubahan / Kirim ulang untuk verifikasi
     |
     | A journal already in the verification queue has no teacher transition, so
     | it opens as a plain edit with the save action only.
     */
    $isRevision = $journal->status === \App\Enums\JournalStatus::PerluRevisi;

    $title = match (true) {
        $isRevision => 'Perbaiki Jurnal',
        $journal->status === \App\Enums\JournalStatus::Draf => 'Lanjutkan Draf Jurnal',
        default => 'Jurnal '.$journal->number,
    };

    $meta = $journal->taught_on->locale('id')->translatedFormat('j F Y')
        .' · '.$journal->class_name
        .' · '.$journal->subject
        .' · diperbarui '.$journal->updated_at->locale('id')->translatedFormat('j F Y');
@endphp

<x-layouts.app role="guru" :active-nav="2" :title="$title">
    <a href="{{ route('guru.journals.index') }}" class="flex items-center gap-1.5 text-13 font-bold text-primary hover:text-primary-ink">
        <x-icon name="arrow-left" :size="16" />
        Kembali ke Riwayat Jurnal
    </a>

    <div class="flex flex-wrap items-center gap-2.5">
        <h1 class="text-22 font-extrabold text-ink lg:text-28">{{ $title }}</h1>
        <x-badge :status="$journal->status->badgeKey()" />
    </div>

    <p class="-mt-3 text-13 font-medium text-muted lg:text-14">{{ $meta }}</p>

    {{-- Revision alert (`rxaHT`) — mandatory when a journal was returned. --}}
    @if ($isRevision)
        <x-alert variant="error" :title="'Catatan revisi dari Kurikulum'">
            {{ $journal->review_note ?? 'Lengkapi bagian yang ditandai Kurikulum.' }}
            <span class="mt-1 block text-12 font-semibold">
                {{ $journal->reviewer?->name ?? 'Kurikulum' }}
                · {{ $journal->reviewed_at?->locale('id')->translatedFormat('j F Y') ?? $journal->updated_at->locale('id')->translatedFormat('j F Y') }}
            </span>
        </x-alert>
    @endif

    <x-guru.journal-form :journal="$journal" :mode="$isRevision ? 'revision' : 'edit'" />
</x-layouts.app>
