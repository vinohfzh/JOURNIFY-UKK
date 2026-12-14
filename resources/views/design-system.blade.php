@php
    /*
     | Foundation verification surface: renders every shared component in the
     | states defined on the .pen Design System page. Not part of the 18
     | handoff screens — it exists so PHASE 1 can be checked visually before
     | the role screens are built on top of it.
     */
@endphp

<x-layouts.app role="guru" :active-nav="1" title="Design System">
    <x-page-header
        title="Design System"
        subtitle="Pemeriksaan komponen dasar JOURNIFY — Phase 1"
    />

    <x-card>
        <x-card-header title="Badge Status" subtitle="Lima status jurnal" />
        <div class="flex flex-wrap items-center gap-3">
            <x-badge status="draf" />
            <x-badge status="waiting" />
            <x-badge status="revision" />
            <x-badge status="resubmitted" />
            <x-badge status="verified" />
        </div>
    </x-card>

    <x-card>
        <x-card-header title="Hero" subtitle="Panel gradien — Guru Dashboard (frame Mk1uz)" />
        {{-- Dummy content mirrors the text in frame `Mk1uz`. --}}
        <x-hero
            date="Senin, 14 Desember 2026"
            greeting="Selamat siang, Rina"
            summary="Anda punya 2 jurnal dalam antrean verifikasi dan 1 jurnal yang perlu diperbaiki."
            meta="3 dari 6"
            meta-label="Jurnal tuntas"
        >
            <x-button icon="plus">Isi jurnal hari ini</x-button>
        </x-hero>
    </x-card>

    <x-card>
        <x-card-header title="Button" subtitle="Primary, secondary, outline, danger" />
        <div class="flex flex-wrap items-center gap-3">
            <x-button icon="plus">Buat Jurnal</x-button>
            <x-button variant="secondary">Simpan Draf</x-button>
            <x-button variant="outline">Lihat Detail</x-button>
            <x-button variant="danger" icon="trash-2">Hapus</x-button>
            <x-button disabled>Nonaktif</x-button>
            <x-button loading>Mengirim…</x-button>
        </div>
    </x-card>

    <x-card>
        <x-card-header title="Alert" subtitle="Info, warning, revisi, success" />
        <div class="flex flex-col gap-3">
            <x-alert variant="info" title="Informasi">
                Jurnal yang sudah dikirim akan masuk ke antrean verifikasi Kurikulum.
            </x-alert>
            <x-alert variant="warning" title="Perlu perhatian">
                2 jurnal sedang menunggu verifikasi sejak 12 Desember 2026.
            </x-alert>
            <x-alert variant="revision" title="Perlu Revisi · Catatan Kurikulum">
                Lengkapi langkah kegiatan inti. Pilih Perbaiki jurnal, simpan perubahan, lalu Kirim ulang.
            </x-alert>
            <x-alert variant="success" title="Berhasil">
                Jurnal berhasil dikirim untuk verifikasi.
            </x-alert>
        </div>
    </x-card>

    <x-card>
        <x-card-header title="Stat Card" subtitle="Dengan dan tanpa tautan" />
        <div class="flex flex-wrap items-stretch gap-4">
            <x-stat-card icon="file-pen" label="Draf" value="1" hint="Tersimpan, belum dikirim" />
            <x-stat-card icon="clock-4" label="Antrean verifikasi" value="2" hint="1 menunggu + 1 dikirim ulang" tone="waiting" />
            <x-stat-card icon="circle-alert" label="Perlu revisi" value="1" hint="Butuh perbaikan" tone="revision" />
            <x-stat-card icon="badge-check" label="Terverifikasi" value="3" hint="Sudah masuk arsip" tone="verified" />
        </div>
    </x-card>

    <x-card>
        <x-card-header title="Filter Bar" subtitle="Search, filter status/kelas/periode, reset — pola Riwayat Jurnal (frame aEkXm)" />
        {{-- Dummy filter values taken from the Filter Bar in frame `aEkXm`. --}}
        <x-filter-bar>
            <div class="min-w-[220px] flex-1">
                <x-input name="ds-q" icon="search" placeholder="Cari materi atau kata kunci…" />
            </div>
            <div class="w-[172px]">
                <x-select name="ds-status">
                    <option>Semua status</option>
                    <option>Menunggu Verifikasi</option>
                    <option>Dikirim Ulang</option>
                    <option>Perlu Revisi</option>
                    <option>Terverifikasi</option>
                </x-select>
            </div>
            <div class="w-[172px]">
                <x-select name="ds-kelas">
                    <option>Semua kelas</option>
                    <option>XI IPA 2</option>
                    <option>VII A</option>
                    <option>VIII B</option>
                </x-select>
            </div>
            <x-button variant="secondary" icon="rotate-ccw">Reset</x-button>
        </x-filter-bar>
    </x-card>

    <x-card>
        <x-card-header title="Progress Card" subtitle="Panel “Jurnal tuntas” — Guru Dashboard (frame xKoMc)" />
        {{-- Dummy figures mirror the Progress Card in frame `xKoMc`. --}}
        <div class="w-full max-w-[420px]">
            <x-progress-card
                title="Jurnal tuntas"
                value="50%"
                :percent="50"
                caption="3 dari 6 jurnal yang diajukan sudah terverifikasi. 1 draf belum diajukan dan tidak dihitung dalam progres."
                :breakdown="[
                    ['label' => 'Terverifikasi', 'value' => '3 jurnal'],
                    ['label' => 'Antrean verifikasi', 'value' => '2 jurnal'],
                    ['label' => 'Perlu revisi', 'value' => '1 jurnal'],
                ]"
            />
        </div>
    </x-card>

    <x-card>
        <x-card-header title="Form Field" subtitle="Input, select, textarea, dan pesan validasi" />
        <div class="grid w-full gap-5 md:grid-cols-2">
            <x-form-field label="Materi Pokok" for="ds-materi" helper="Tuliskan materi sesuai rencana pembelajaran." required>
                <x-input id="ds-materi" name="materi" placeholder="Turunan Fungsi Aljabar" icon="file-text" />
            </x-form-field>

            <x-form-field label="Kelas" for="ds-kelas" helper="Pilih kelas yang Anda ampu.">
                <x-select id="ds-kelas" name="kelas">
                    <option>XI IPA 2</option>
                    <option>VII A</option>
                    <option>VIII B</option>
                </x-select>
            </x-form-field>

            <x-form-field label="Catatan Kurikulum" for="ds-catatan" helper="Catatan wajib diisi saat meminta revisi." invalid required>
                <x-textarea id="ds-catatan" name="catatan" invalid placeholder="Tulis catatan untuk guru…" />
            </x-form-field>

            <x-form-field label="Tanggal" for="ds-tanggal">
                <x-input id="ds-tanggal" name="tanggal" value="14/12/2026" icon="calendar-days" />
            </x-form-field>
        </div>
    </x-card>

    <x-card>
        <x-card-header title="Tab" subtitle="Status jurnal pada Verifikasi Jurnal" />
        <x-tabs :items="[
            ['label' => 'Semua', 'count' => '24'],
            ['label' => 'Menunggu', 'count' => '5'],
            ['label' => 'Dikirim Ulang', 'count' => '3'],
            ['label' => 'Perlu Revisi', 'count' => '2'],
            ['label' => 'Terverifikasi', 'count' => '14'],
        ]" :active="1" />
    </x-card>

    <x-card>
        <x-card-header title="Table" subtitle="Header, baris status, dan aksi" />
        <x-table>
            <x-table-head>
                <x-th width="112px">Tanggal</x-th>
                <x-th width="170px">Guru · Mapel</x-th>
                <x-th width="96px">Kelas</x-th>
                <x-th grow>Materi Pokok</x-th>
                <x-th width="184px">Status</x-th>
                <x-th width="148px">Aksi</x-th>
            </x-table-head>

            <x-table-row interactive>
                <div style="width: 112px" class="flex shrink-0 items-center px-3 text-13 font-bold text-ink">14 Des 2026</div>
                <x-td width="170px" stack>
                    <span class="text-13 font-bold text-ink">Rina Wulandari</span>
                    <span class="text-12 font-medium text-muted">XI IPA 2 · Matematika</span>
                </x-td>
                <x-td width="96px">Jam ke-1–2</x-td>
                <x-td grow>Turunan Fungsi Aljabar</x-td>
                <x-td width="184px"><x-badge status="waiting" /></x-td>
                <x-td width="148px"><x-button variant="secondary" size="sm">Tinjau</x-button></x-td>
            </x-table-row>

            <x-table-row interactive>
                <div style="width: 112px" class="flex shrink-0 items-center px-3 text-13 font-bold text-ink">5 Des 2026</div>
                <x-td width="170px" stack>
                    <span class="text-13 font-bold text-ink">Rina Wulandari</span>
                    <span class="text-12 font-medium text-muted">VIII B · Matematika</span>
                </x-td>
                <x-td width="96px">Jam ke-3–4</x-td>
                <x-td grow>Sistem persamaan linear dua variabel</x-td>
                <x-td width="184px"><x-badge status="resubmitted" /></x-td>
                <x-td width="148px"><x-button variant="secondary" size="sm">Tinjau</x-button></x-td>
            </x-table-row>

            <x-table-row interactive>
                <div style="width: 112px" class="flex shrink-0 items-center px-3 text-13 font-bold text-ink">4 Des 2026</div>
                <x-td width="170px" stack>
                    <span class="text-13 font-bold text-ink">Rina Wulandari</span>
                    <span class="text-12 font-medium text-muted">VII A · Matematika</span>
                </x-td>
                <x-td width="96px">Jam ke-1–2</x-td>
                <x-td grow>Operasi bilangan bulat</x-td>
                <x-td width="184px"><x-badge status="revision" /></x-td>
                <x-td width="148px"><x-button variant="secondary" size="sm" href="#">Perbaiki</x-button></x-td>
            </x-table-row>
        </x-table>

        <x-pagination summary="Menampilkan 1–6 dari 24 jurnal" :current="1" :pages="[1, 2, 3]" />
    </x-card>

    <x-card>
        <x-card-header title="Empty, Loading, Toast, Modal" subtitle="State alternatif" />
        <div class="grid w-full gap-4 lg:grid-cols-2">
            <x-empty-state variant="empty" />
            <x-empty-state variant="no-results" />
            <x-empty-state variant="error" />
            <x-loading-state :rows="4" />
        </div>

        <div class="flex flex-col gap-3">
            <x-toast variant="success" body="Jurnal berhasil dikirim untuk verifikasi." />
            <x-toast variant="error" body="Perubahan tidak disimpan. Coba lagi." />
        </div>

        <x-modal id="ds-modal" :open="true" tone="info" title="Verifikasi jurnal ini?">
            Jurnal akan ditandai Terverifikasi dan diteruskan ke arsip Tata Usaha.
            <x-slot:actions>
                <x-button variant="secondary">Batal</x-button>
                <x-button icon="badge-check">Setujui &amp; Verifikasi</x-button>
            </x-slot:actions>
        </x-modal>
    </x-card>
</x-layouts.app>
