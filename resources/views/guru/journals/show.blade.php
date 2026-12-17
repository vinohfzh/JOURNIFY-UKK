@php
    /*
     | PHASE 3 — journal detail.
     |
     | The Guru design shows a record's content inside the form (revision mode)
     | rather than on a dedicated read-only screen. Verification statuses the
     | teacher cannot edit (menunggu verifikasi, dikirim ulang, terverifikasi)
     | still need a readable view, so this screen presents the same fields the
     | form edits, using the "Detail" block pattern from the Tinjau Jurnal frame.
     |
     | It is deliberately read-only: no field here is editable, and the action
     | is either "Perbaiki jurnal" (when allowed) or back to the history list.
     */
    $editable = $journal->canBeEditedByTeacher();

    $badge = $journal->status->badgeKey();

    $alertTone = match ($journal->status) {
        \App\Enums\JournalStatus::PerluRevisi => 'error',
        \App\Enums\JournalStatus::Terverifikasi => 'success',
        \App\Enums\JournalStatus::MenungguVerifikasi, \App\Enums\JournalStatus::DikirimUlang => 'warning',
        default => 'info',
    };
@endphp

<x-layouts.app role="guru" :active-nav="3" :title="$journal->material">
    @if (session('status'))
        @php
            $toast = match (session('status')) {
                'journal-submitted' => ['variant' => 'success', 'title' => 'Jurnal dikirim', 'body' => 'Jurnal masuk antrean verifikasi Kurikulum.'],
                'journal-saved' => ['variant' => 'success', 'title' => 'Perubahan tersimpan', 'body' => 'Status jurnal tidak berubah.'],
                'journal-drafted' => ['variant' => 'success', 'title' => 'Draf tersimpan', 'body' => 'Jurnal dapat dilanjutkan dari Riwayat Jurnal.'],
                default => null,
            };
        @endphp
        @if ($toast)
            <x-toast :variant="$toast['variant']" :title="$toast['title']" :body="$toast['body']" class="max-w-[360px]" />
        @endif
    @endif

    <a href="{{ route('guru.journals.index') }}" class="flex items-center gap-1.5 text-13 font-bold text-primary hover:text-primary-ink">
        <x-icon name="arrow-left" :size="16" />
        Kembali ke Riwayat Jurnal
    </a>

    <div class="flex flex-wrap items-center gap-2.5">
        <h1 class="text-22 font-extrabold text-ink lg:text-28">{{ $journal->material }}</h1>
        <x-badge :status="$badge" />
    </div>

    <p class="-mt-3 text-13 font-medium text-muted lg:text-14">
        {{ $journal->number }} ·
        {{ $journal->taught_on->locale('id')->translatedFormat('j F Y') }} ·
        {{ $journal->class_name }} ·
        {{ $journal->subject }} ·
        {{ $journal->learning_type->label() }} ·
        {{ $journal->session }}
    </p>

    @if ($journal->status === \App\Enums\JournalStatus::PerluRevisi)
        <x-alert variant="error" title="Catatan revisi dari Kurikulum">
            {{ $journal->review_note ?? 'Lengkapi bagian yang ditandai Kurikulum.' }}
            <span class="mt-1 block text-12 font-semibold">
                {{ $journal->reviewer?->name ?? 'Kurikulum' }}
                · {{ $journal->reviewed_at?->locale('id')->translatedFormat('j F Y') }}
            </span>
        </x-alert>
    @elseif ($journal->status === \App\Enums\JournalStatus::Terverifikasi)
        <x-alert variant="success" title="Jurnal terverifikasi">
            Jurnal ini sudah diverifikasi dan masuk arsip Tata Usaha. Jurnal terverifikasi tidak dapat diubah.
        </x-alert>
    @else
        <x-alert variant="warning" title="Menunggu verifikasi">
            Jurnal sudah dikirim ke Kurikulum. Anda masih dapat memperbaiki isinya, tetapi status tidak berubah sampai Kurikulum meninjau.
        </x-alert>
    @endif

    <div class="grid gap-3 lg:grid-cols-[minmax(0,648px)_minmax(0,1fr)] lg:items-start">
        <div class="flex flex-col gap-4 rounded-md border border-border bg-surface p-5">
            @foreach ([
                ['label' => 'Materi pokok', 'value' => $journal->material],
                ['label' => 'Tujuan pembelajaran', 'value' => $journal->objective],
                ['label' => 'Ringkasan kegiatan pembelajaran', 'value' => $journal->activity_summary],
                ['label' => 'Catatan tambahan', 'value' => $journal->notes ?: '—'],
            ] as $block)
                <div class="flex flex-col gap-1 border-b border-border pb-4 last:border-b-0 last:pb-0">
                    <p class="text-12 font-bold tracking-wide text-muted uppercase">{{ $block['label'] }}</p>
                    <p class="text-13 font-medium whitespace-pre-line text-ink-2">{{ $block['value'] }}</p>
                </div>
            @endforeach

            @if ($journal->attachments->isNotEmpty())
                <div class="flex flex-col gap-2">
                    <p class="text-12 font-bold tracking-wide text-muted uppercase">Lampiran</p>
                    @foreach ($journal->attachments as $attachment)
                        <div class="flex items-center gap-2.5 rounded-sm bg-surface-2 p-2.5">
                            <x-icon name="file-text" :size="18" class="shrink-0 text-ver-fg" />
                            <div class="flex min-w-0 flex-1 flex-col">
                                <p class="truncate text-13 font-bold text-ink">{{ $attachment->original_name }}</p>
                                <p class="text-12 font-medium text-muted">{{ $attachment->humanSize() }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="flex flex-col gap-3">
            <div class="flex flex-col gap-3 rounded-md border border-border bg-surface p-5">
                <p class="text-16 font-bold text-ink">Ringkasan jurnal</p>
                @foreach ([
                    ['label' => 'Status saat ini', 'value' => $journal->status->label()],
                    ['label' => 'Nomor jurnal', 'value' => $journal->number],
                    ['label' => 'Jam ke- / sesi', 'value' => $journal->session],
                    ['label' => 'Jenis pembelajaran', 'value' => $journal->learning_type->label()],
                    ['label' => 'Siswa hadir', 'value' => (string) $journal->students_present],
                    ['label' => 'Tidak hadir', 'value' => (string) $journal->students_absent],
                    ['label' => 'Diajukan', 'value' => $journal->submitted_at?->locale('id')->translatedFormat('j M Y') ?? 'Belum diajukan'],
                ] as $row)
                    <div class="flex items-center gap-2">
                        <span class="min-w-0 flex-1 text-12 font-medium text-muted">{{ $row['label'] }}</span>
                        <span class="shrink-0 text-12 font-bold text-ink">{{ $row['value'] }}</span>
                    </div>
                @endforeach
            </div>

            <div class="flex flex-col gap-2.5">
                @if ($editable)
                    <x-button variant="primary" icon="pencil" :href="route('guru.journals.edit', $journal)" class="w-full">
                        {{ $journal->status === \App\Enums\JournalStatus::PerluRevisi ? 'Perbaiki jurnal' : 'Ubah jurnal' }}
                    </x-button>
                @endif
                <x-button variant="secondary" :href="route('guru.journals.index')" class="w-full">Kembali ke riwayat</x-button>
            </div>
        </div>
    </div>
</x-layouts.app>