@php
    /*
     | PHASE 3 — Riwayat Jurnal.
     |
     | Frames: `iG0H2` (desktop table) and `Rzqvq` (mobile cards).
     |
     | Filters follow the design: search, status, class, period.
     | "Kelas · Mapel" is one column, as drawn (`Table Header / 6`).
     | The revision note is shown inline under a `perlu_revisi` row (`hJNUX`).
     |
     | Action labels per status are the design's own mapping:
     |   draf                → "Lanjutkan draf" (secondary on desktop, primary on
     |                          mobile — the mobile frame promotes it)
     |   perlu_revisi        → "Perbaiki jurnal" (primary)
     |   menunggu/dikirim    → "Lihat"
     |   terverifikasi       → "Lihat"
     */
    use App\Enums\JournalStatus;
    use App\Support\JournalReferenceData;

    $statusOptions = [
        JournalStatus::Draf,
        JournalStatus::MenungguVerifikasi,
        JournalStatus::PerluRevisi,
        JournalStatus::DikirimUlang,
        JournalStatus::Terverifikasi,
    ];

    // Empty until the school's master data is handed over (config/journal.php).
    $classOptions = JournalReferenceData::classes();

    $periodValue = $filters['period'] !== '' ? $filters['period'] : now()->format('Y-m');
    $total = $journals->total();
@endphp

<x-layouts.app role="guru" :active-nav="3" title="Riwayat Jurnal">
    <x-page-header
        title="Riwayat Jurnal"
        subtitle="Pantau status verifikasi, catatan revisi, dan arsip jurnal Anda."
    >
        <x-button variant="primary" icon="plus" :href="route('guru.journals.create')">Buat jurnal</x-button>
    </x-page-header>

    {{-- Filter Bar (`aEkXm` desktop / `Mu2bX` mobile) --}}
    <form method="GET" action="{{ route('guru.journals.index') }}" class="flex flex-col gap-2.5 rounded-md border border-border bg-surface p-4 lg:flex-row lg:flex-wrap lg:items-center">
        <div class="min-w-0 flex-1">
            <x-input
                name="q"
                :value="$filters['q']"
                icon="search"
                placeholder="Cari materi atau mata pelajaran…"
                aria-label="Cari materi atau mata pelajaran"
            />
        </div>

        <div class="grid grid-cols-2 gap-2.5 lg:contents">
            <x-select name="status" class="lg:w-[172px]" aria-label="Filter status">
                <option value="">Semua status</option>
                @foreach ($statusOptions as $status)
                    <option value="{{ $status->value }}" @selected($filters['status'] === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </x-select>

            {{-- Desktop shows class + period inline; mobile reveals them through
                 the design's "Filter" button (`GjBwO`) which is this same form.
                 The class list is the school's master data, empty until it is
                 handed over; a filter with no options would be a dead control. --}}
            @if ($classOptions !== [])
                <x-select name="class" class="lg:w-[172px]" aria-label="Filter kelas">
                    <option value="">Semua kelas</option>
                    @foreach ($classOptions as $class)
                        <option value="{{ $class }}" @selected($filters['class'] === $class)>{{ $class }}</option>
                    @endforeach
                </x-select>
            @endif

            <label class="col-span-2 flex flex-col gap-1 lg:col-auto lg:w-[172px]">
                <span class="sr-only">Filter periode</span>
                <input
                    type="month"
                    name="period"
                    value="{{ $periodValue }}"
                    class="h-11 w-full rounded-btn border border-border-strong bg-surface px-3 text-14 font-medium text-ink focus:border-primary focus:ring-2 focus:ring-primary focus:outline-none"
                />
            </label>

            <div class="col-span-2 flex items-center gap-2.5 lg:col-auto">
                <x-button type="submit" variant="primary" icon="filter" class="flex-1 lg:hidden">Terapkan filter</x-button>
                {{-- The desktop variant lives in a wrapper rather than carrying
                     `hidden` itself: Button hardcodes `inline-flex`, and Tailwind
                     emits `.inline-flex` after `.hidden`, so the caller's `hidden`
                     would lose on the same element. --}}
                <div class="hidden lg:block">
                    <x-button type="submit" variant="secondary" icon="filter">Terapkan</x-button>
                </div>
                @if ($hasFilters || $filters['period'] !== '')
                    <x-button variant="secondary" icon="rotate-ccw" :href="route('guru.journals.index')" class="flex-1 lg:flex-none">Reset</x-button>
                @endif
            </div>
        </div>
    </form>

    {{-- Active filter chips — mobile frame `U375an`. --}}
    @if ($periodLabel || $filters['status'] !== '' || $filters['class'] !== '' || $filters['q'] !== '')
        <div class="flex flex-wrap items-center gap-2">
            @if ($periodLabel)
                <span class="flex h-8 items-center gap-1.5 rounded-pill bg-info-bg px-2.5 text-12 font-bold text-info">
                    Periode: {{ $periodLabel }}
                </span>
            @endif
            @if ($filters['status'] !== '')
                <span class="flex h-8 items-center gap-1.5 rounded-pill bg-info-bg px-2.5 text-12 font-bold text-info">
                    Status: {{ JournalStatus::tryFrom($filters['status'])?->label() }}
                </span>
            @endif
            @if ($filters['class'] !== '')
                <span class="flex h-8 items-center gap-1.5 rounded-pill bg-info-bg px-2.5 text-12 font-bold text-info">
                    Kelas: {{ $filters['class'] }}
                </span>
            @endif
            @if ($filters['q'] !== '')
                <span class="flex h-8 items-center gap-1.5 rounded-pill bg-info-bg px-2.5 text-12 font-bold text-info">
                    “{{ $filters['q'] }}”
                </span>
            @endif
        </div>
    @endif

    {{-- Table Card (desktop, `X4SREO`) --}}
    <div class="hidden flex-col overflow-hidden rounded-md border border-border bg-surface lg:flex">
        <div class="flex flex-col gap-0.5 border-b border-border px-4 py-3.5">
            <h2 class="text-16 font-bold text-ink">Semua jurnal</h2>
            <p class="text-12 font-medium text-muted">
                {{ $total }} jurnal
                @if ($periodLabel) · Periode {{ $periodLabel }} @endif
                · status dan aksi dibedakan per tahap
            </p>
        </div>

        @if ($journals->isEmpty())
            <div class="p-4">
                <x-empty-state
                    :variant="$hasFilters ? 'no-results' : 'empty'"
                    :title="$hasFilters ? 'Tidak ada hasil untuk filter ini' : 'Belum ada jurnal pada periode ini'"
                    :body="$hasFilters ? 'Ubah kata kunci atau hapus filter aktif, lalu coba lagi.' : 'Ubah filter periode, atau buat jurnal baru untuk mulai mencatat.'"
                >
                    <x-button variant="primary" icon="plus" :href="route('guru.journals.create')">Buat jurnal</x-button>
                </x-empty-state>
            </div>
        @else
            <div class="flex w-full flex-col">
                <x-table-head>
                    <x-th width="112px">Tanggal</x-th>
                    <x-th width="172px">Kelas · Mapel</x-th>
                    <x-th width="96px">Sesi</x-th>
                    <x-th width="88px">Jenis</x-th>
                    <x-th :grow="true">Materi pokok</x-th>
                    <x-th width="184px">Status</x-th>
                    <x-th width="168px">Aksi</x-th>
                </x-table-head>

                @foreach ($journals as $journal)
                    @php $revision = $journal->status === JournalStatus::PerluRevisi; @endphp
                    <div class="flex flex-col border-b border-border last:border-b-0">
                        <div class="flex h-14 w-full items-center hover:bg-surface-2">
                            <x-td width="112px" class="font-bold text-ink">{{ $journal->taught_on->locale('id')->translatedFormat('j M Y') }}</x-td>
                            <x-td width="172px">{{ $journal->classSubject() }}</x-td>
                            <x-td width="96px">{{ $journal->session }}</x-td>
                            <x-td width="88px">{{ $journal->learning_type->label() }}</x-td>
                            <x-td :grow="true">
                                <a href="{{ route('guru.journals.show', $journal) }}" class="block truncate hover:text-primary">{{ $journal->material }}</a>
                            </x-td>
                            <x-td width="184px"><x-badge :status="$journal->status->badgeKey()" /></x-td>
                            <x-td width="168px">
                                @if ($journal->status === JournalStatus::Draf)
                                    <x-button size="sm" variant="secondary" :href="route('guru.journals.edit', $journal)">Lanjutkan draf</x-button>
                                @elseif ($revision)
                                    <x-button size="sm" variant="primary" :href="route('guru.journals.edit', $journal)">Perbaiki jurnal</x-button>
                                @else
                                    <x-button size="sm" variant="secondary" :href="route('guru.journals.show', $journal)">Lihat</x-button>
                                @endif
                            </x-td>
                        </div>

                        @if ($revision && $journal->review_note)
                            <div class="flex items-start gap-2 bg-rev-bg px-3 py-2.5">
                                <x-icon name="message-square" :size="14" class="mt-0.5 shrink-0 text-rev-fg" />
                                <p class="text-12 font-medium text-rev-fg">
                                    Catatan Kurikulum ({{ $journal->reviewed_at?->locale('id')->translatedFormat('j M Y') ?? $journal->updated_at->locale('id')->translatedFormat('j M Y') }}): {{ $journal->review_note }}
                                </p>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif

        @if ($journals->isNotEmpty())
            @php
                // Build a real URL per page so the pager never emits href="#".
                $pageUrls = [];
                foreach (range(max(1, $journals->currentPage() - 1), min($journals->lastPage(), $journals->currentPage() + 1)) as $page) {
                    $pageUrls[$page] = $journals->url($page);
                }

                // The design's Summary reads "Menampilkan 7 jurnal" when everything
                // fits on one page, and "Menampilkan 1–8 dari 15 jurnal" once there
                // are several pages.
                $first = $journals->firstItem() ?? 0;
                $last = $journals->lastItem() ?? 0;
                $summary = $journals->lastPage() > 1
                    ? "Menampilkan {$first}–{$last} dari {$journals->total()} jurnal"
                    : "Menampilkan {$journals->total()} jurnal";
            @endphp
            <x-pagination
                class="border-t border-border px-4 py-3"
                :summary="$summary"
                :note="$periodLabel ? $periodLabel.' · semua jurnal ditampilkan' : 'semua jurnal ditampilkan'"
                :current="$journals->currentPage()"
                :pages="array_keys($pageUrls)"
                :page-urls="$pageUrls"
                :prev-url="$journals->previousPageUrl()"
                :next-url="$journals->nextPageUrl()"
            />
        @endif
    </div>

    {{-- Mobile cards (`ttDgL`) --}}
    <div class="flex flex-col gap-2.5 lg:hidden">
        @if ($journals->isEmpty())
            <x-empty-state
                :variant="$hasFilters ? 'no-results' : 'empty'"
                :title="$hasFilters ? 'Tidak ada hasil untuk filter ini' : 'Belum ada jurnal pada periode ini'"
                :body="$hasFilters ? 'Ubah kata kunci atau hapus filter aktif, lalu coba lagi.' : 'Ubah filter periode, atau buat jurnal baru.'"
            >
                <x-button variant="primary" icon="plus" :href="route('guru.journals.create')">Buat jurnal</x-button>
            </x-empty-state>
        @else
            @foreach ($journals as $journal)
                @php
                    $revision = $journal->status === JournalStatus::PerluRevisi;
                    $subLabel = match ($journal->status) {
                        JournalStatus::Draf => 'Disimpan '.$journal->updated_at->locale('id')->translatedFormat('j M Y'),
                        JournalStatus::MenungguVerifikasi => $journal->session.' · '.$journal->learning_type->label().' · menunggu verifikasi',
                        JournalStatus::DikirimUlang => 'Dikirim ulang '.$journal->submitted_at?->locale('id')->translatedFormat('j M Y'),
                        JournalStatus::PerluRevisi => 'Ditinjau '.$journal->reviewed_at?->locale('id')->translatedFormat('j M Y'),
                        JournalStatus::Terverifikasi => 'Terverifikasi '.$journal->verified_at?->locale('id')->translatedFormat('j M Y'),
                    };
                @endphp

                <div class="flex flex-col gap-2.5 rounded-md border border-border bg-surface p-3.5">
                    <div class="flex items-center gap-2">
                        <p class="min-w-0 flex-1 truncate text-12 font-bold text-muted">
                            {{ $journal->taught_on->locale('id')->translatedFormat('j M Y') }} · {{ $journal->class_name }}
                        </p>
                        <x-badge :status="$journal->status->badgeKey()" />
                    </div>

                    <p class="text-16 font-bold text-ink">{{ $journal->material }}</p>
                    <p class="text-13 font-medium text-ink-2">{{ $subLabel }}</p>

                    @if ($revision && $journal->review_note)
                        <div class="flex items-start gap-1.5 rounded-sm bg-rev-bg px-2.5 py-2">
                            <x-icon name="message-square" :size="14" class="mt-0.5 shrink-0 text-rev-fg" />
                            <p class="text-12 font-medium text-rev-fg">{{ $journal->review_note }}</p>
                        </div>
                    @endif

                    @if ($journal->status === JournalStatus::Draf)
                        <x-button variant="primary" icon="pencil" :href="route('guru.journals.edit', $journal)" class="w-full">Lanjutkan draf</x-button>
                    @elseif ($revision)
                        <x-button variant="primary" icon="pencil" :href="route('guru.journals.edit', $journal)" class="w-full">Perbaiki jurnal</x-button>
                    @else
                        <x-button variant="secondary" :href="route('guru.journals.show', $journal)" class="w-full">Lihat detail</x-button>
                    @endif
                </div>
            @endforeach

            @if ($journals->hasMorePages())
                <div class="flex flex-col gap-1.5 rounded-md bg-surface-2 p-3">
                    <p class="text-center text-12 font-bold text-muted">
                        Menampilkan {{ $journals->count() }} dari {{ $journals->total() }} jurnal
                    </p>
                    <x-button variant="secondary" :href="$journals->nextPageUrl()" class="w-full">Muat lebih banyak</x-button>
                </div>
            @else
                <div class="flex flex-col gap-1.5 rounded-md bg-surface-2 p-3">
                    <p class="text-center text-12 font-bold text-muted">Semua {{ $journals->total() }} jurnal sudah ditampilkan</p>
                    <p class="text-center text-12 font-medium text-subtle">Tidak ada data lain pada filter ini.</p>
                </div>
            @endif
        @endif
    </div>
</x-layouts.app>