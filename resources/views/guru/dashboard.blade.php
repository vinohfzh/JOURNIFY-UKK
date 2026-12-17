@php
    /*
     | PHASE 3 — Dasbor Guru.
     |
     | Frames: `ftW0c` (desktop 1280) and `W0bn1m` (mobile 390).
     |
     | Desktop order: Page Header → Hero → Revision Alert → Stat Row (4) →
     |                Grid[ Latest Card + Progress Card ]
     | Mobile order:  Greeting (hero compressed) → Stat Grid (2x2) → Alert →
     |                Latest (journal cards) → Progress Card
     |
     | Every number comes from App\Support\GuruDashboardSummary; the view only
     | formats. Draft is excluded from the progress figure, exactly as the
     | design's caption states.
     */
    $teacherName = str($teacher->name)->before(' ')->toString();
    $greeting = now()->hour < 11 ? 'Selamat pagi' : (now()->hour < 15 ? 'Selamat siang' : (now()->hour < 19 ? 'Selamat sore' : 'Selamat malam'));

    $dayNames = ['Sunday' => 'MINGGU', 'Monday' => 'SENIN', 'Tuesday' => 'SELASA', 'Wednesday' => 'RABU', 'Thursday' => 'KAMIS', 'Friday' => 'JUMAT', 'Saturday' => 'SABTU'];
    $monthNames = [1 => 'JANUARI', 2 => 'FEBRUARI', 3 => 'MARET', 4 => 'APRIL', 5 => 'MEI', 6 => 'JUNI', 7 => 'JULI', 8 => 'AGUSTUS', 9 => 'SEPTEMBER', 10 => 'OKTOBER', 11 => 'NOVEMBER', 12 => 'DESEMBER'];
    $dateLabel = $dayNames[now()->format('l')].', '.now()->day.' '.$monthNames[(int) now()->month].' '.now()->year;

    $periodLabel = now()->locale('id')->translatedFormat('F Y');
    $progress = $summary->progressPercent();
@endphp

<x-layouts.app role="guru" :active-nav="1" title="Dasbor Guru">
    {{-- Page Header — frame `hBRzd`. Desktop only in the design; the mobile
         frame starts with the greeting card instead. --}}
    <x-page-header
        class="hidden lg:flex"
        title="Dasbor Guru"
        subtitle="Ringkasan jurnal mengajar Anda — {{ $periodLabel }}"
    >
        <x-button variant="primary" icon="plus" :href="route('guru.journals.create')">Buat jurnal</x-button>
    </x-page-header>

    {{-- Hero — frame `Mk1uz`. Greeting + summary + CTA on the gradient panel. --}}
    <x-hero
        :date="$dateLabel"
        :greeting="$greeting.', '.$teacherName"
        summary="{{ $summary->queue }} jurnal dalam antrean verifikasi dan {{ $summary->revision }} jurnal yang perlu diperbaiki."
        class="hidden lg:flex"
    >
        <x-button variant="secondary" icon="pencil" :href="route('guru.journals.create')">Isi jurnal hari ini</x-button>
    </x-hero>

    {{-- Mobile greeting — frame `Bt7WC`. Same gradient, compressed type. --}}
    <div class="flex flex-col gap-1.5 overflow-hidden rounded-md bg-gradient-to-br from-primary to-secondary p-4.5 lg:hidden">
        <p class="text-12 font-bold tracking-wide text-white/80 uppercase">{{ $dateLabel }}</p>
        <h2 class="text-22 font-extrabold text-white">{{ $greeting }}, {{ $teacherName }}</h2>
        <p class="text-13 font-medium text-white/85">
            {{ $summary->queue }} jurnal menunggu verifikasi, {{ $summary->revision }} jurnal perlu diperbaiki.
        </p>
        <x-button variant="secondary" icon="pencil" :href="route('guru.journals.create')" class="mt-1.5 w-full">
            Isi jurnal hari ini
        </x-button>
    </div>

    {{-- Revision Alert — "Perlu tindakan · jurnal 4 Desember". Only rendered when
         a journal is actually returned, so the state is data-driven. --}}
    @if ($summary->revisionJournal)
        <x-alert variant="error" :title="'Perlu tindakan · jurnal '.$summary->revisionJournal->taught_on->locale('id')->translatedFormat('j F')">
            <span class="lg:hidden">{{ $summary->revisionJournal->review_note ?? 'Lengkapi bagian yang ditandai, lalu kirim ulang.' }}</span>
            <span class="hidden lg:inline">Catatan Kurikulum: {{ $summary->revisionJournal->review_note ?? 'lengkapi langkah kegiatan inti.' }} Pilih Perbaiki jurnal, simpan perubahan, lalu Kirim ulang.</span>
        </x-alert>
    @endif

    {{-- Stat Row — frame `maUEz`. 4 interactive cards; 2x2 on mobile (`qjStR`). --}}
    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        <x-stat-card
            icon="file-pen"
            tone="default"
            label="Draf"
            :value="$summary->draf"
            hint="Tersimpan, belum dikirim"
            :href="route('guru.journals.index', ['status' => 'draf'])"
        />
        <x-stat-card
            icon="clock-4"
            tone="waiting"
            label="Antrean verifikasi"
            :value="$summary->queue"
            hint="Menunggu tinjauan"
            :href="route('guru.journals.index', ['status' => 'menunggu_verifikasi'])"
        />
        <x-stat-card
            icon="circle-alert"
            tone="revision"
            label="Perlu revisi"
            :value="$summary->revision"
            hint="Butuh perbaikan"
            :href="route('guru.journals.index', ['status' => 'perlu_revisi'])"
        />
        <x-stat-card
            icon="badge-check"
            tone="verified"
            label="Terverifikasi"
            :value="$summary->verified"
            hint="Sudah masuk arsip"
            :href="route('guru.journals.index', ['status' => 'terverifikasi'])"
        />
    </div>

    <div class="grid gap-3 lg:grid-cols-[minmax(0,648px)_minmax(0,1fr)]">
        {{-- Latest Card — desktop table (`x6WzN`). Hidden on mobile, where the
             design uses journal cards instead (`c92ZVn`). --}}
        <div class="hidden flex-col overflow-hidden rounded-md border border-border bg-surface lg:flex">
            <div class="flex items-center gap-3 border-b border-border px-4 py-3.5">
                <div class="flex min-w-0 flex-1 flex-col gap-0.5">
                    <h2 class="text-16 font-bold text-ink">Jurnal terbaru</h2>
                    <p class="text-12 font-medium text-muted">{{ $summary->latest->count() }} dari {{ $summary->total }} jurnal terakhir</p>
                </div>
                <a href="{{ route('guru.journals.index') }}" class="text-13 font-bold text-primary hover:text-primary-ink">Lihat semua</a>
            </div>

            @if ($summary->latest->isEmpty())
                <div class="p-4">
                    <x-empty-state variant="empty" title="Belum ada jurnal" body="Jurnal yang Anda buat akan muncul di sini." />
                </div>
            @else
                <div class="flex w-full flex-col">
                    <x-table-head>
                        <x-th width="112px">Tanggal</x-th>
                        <x-th width="172px">Kelas · Mapel</x-th>
                        <x-th :grow="true">Materi pokok</x-th>
                        <x-th width="200px">Status</x-th>
                    </x-table-head>

                    @foreach ($summary->latest as $journal)
                        <div class="flex h-14 w-full items-center border-b border-border last:border-b-0 hover:bg-surface-2">
                            <x-td width="112px" class="font-bold text-ink">{{ $journal->taught_on->locale('id')->translatedFormat('j M Y') }}</x-td>
                            <x-td width="172px">{{ $journal->classSubject() }}</x-td>
                            <x-td :grow="true">
                                <a href="{{ route('guru.journals.show', $journal) }}" class="block truncate hover:text-primary">{{ $journal->material }}</a>
                            </x-td>
                            <x-td width="200px"><x-badge :status="$journal->status->badgeKey()" /></x-td>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Mobile latest list — frame `c92ZVn` / `Mu2P6`.
             `min-w-0` matters: this is a grid item whose children include a
             non-shrinking status badge, and without it the automatic minimum
             width lets the longest badge widen the whole column past 390px. --}}
        <div class="flex min-w-0 flex-col gap-2.5 lg:hidden">
            <div class="flex items-center gap-2">
                <h2 class="min-w-0 flex-1 text-16 font-bold text-ink">Jurnal terbaru</h2>
                <a href="{{ route('guru.journals.index') }}" class="text-13 font-bold text-primary">Lihat semua</a>
            </div>

            @if ($summary->latest->isEmpty())
                <x-empty-state variant="empty" title="Belum ada jurnal" body="Jurnal yang Anda buat akan muncul di sini." />
            @else
                @foreach ($summary->latest as $journal)
                    <div class="flex flex-col gap-2.5 rounded-md border border-border bg-surface p-3.5">
                        <div class="flex min-w-0 items-center gap-2">
                            <p class="min-w-0 flex-1 truncate text-12 font-bold text-muted">
                                {{ $journal->taught_on->locale('id')->translatedFormat('j M Y') }} · {{ $journal->class_name }} · {{ $journal->subject }}
                            </p>
                            <x-badge :status="$journal->status->badgeKey()" />
                        </div>
                        <p class="text-16 font-bold text-ink">{{ $journal->material }}</p>
                        <x-button
                            variant="secondary"
                            :href="route('guru.journals.show', $journal)"
                            class="w-full"
                        >{{ $journal->canBeEditedByTeacher() && $journal->status === \App\Enums\JournalStatus::Draf ? 'Lanjutkan draf' : 'Lihat detail' }}</x-button>
                    </div>
                @endforeach
            @endif
        </div>

        {{-- Progress Card — frame `xKoMc` (desktop) / `XN9z2` (mobile). --}}
        <div class="flex flex-col gap-3.5 rounded-md border border-border bg-surface p-5">
            <p class="text-16 font-bold text-ink">Jurnal tuntas</p>
            <p class="text-22 font-extrabold text-ink lg:text-32">{{ $progress }}%</p>

            <div class="h-2 w-full overflow-hidden rounded-pill bg-draf-bg" role="progressbar"
                 aria-valuenow="{{ $progress }}" aria-valuemin="0" aria-valuemax="100" aria-label="Jurnal tuntas">
                <div class="h-full rounded-pill bg-primary" style="width: {{ $progress }}%"></div>
            </div>

            <p class="text-12 font-medium text-muted">
                {{ $summary->verified }} dari {{ $summary->submitted }} jurnal yang diajukan sudah terverifikasi.
                @if ($summary->draf > 0)
                    {{ $summary->draf }} draf belum diajukan dan tidak dihitung dalam progres.
                @endif
            </p>

            <div class="flex flex-col gap-2">
                @foreach ([
                    ['label' => 'Terverifikasi', 'value' => $summary->verified.' jurnal'],
                    ['label' => 'Antrean verifikasi', 'value' => $summary->queue.' jurnal'],
                    ['label' => 'Perlu revisi', 'value' => $summary->revision.' jurnal'],
                ] as $row)
                    <div class="flex items-center gap-2">
                        <span class="min-w-0 flex-1 text-12 font-medium text-muted">{{ $row['label'] }}</span>
                        <span class="shrink-0 text-12 font-bold text-ink">{{ $row['value'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</x-layouts.app>