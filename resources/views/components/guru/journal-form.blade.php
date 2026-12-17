@props([
    'journal' => null,
    'mode' => 'create',
])

@php
    /*
     | PHASE 3 — shared journal form body.
     |
     | Used by the create screen (`Ftvlb` create mode) and the edit screen
     | (`Ftvlb` draft / revision modes). Fields are exactly the ones the design
     | draws in `lfIj9`, `kltyj` and `L8pyUJ`:
     |
     |   1 Informasi Pembelajaran   : Tanggal mengajar, Kelas, Mata pelajaran, Jam ke-
     |   2 Detail Materi & Kegiatan : Materi pokok, Tujuan pembelajaran, Ringkasan kegiatan
     |   3 Kehadiran, Catatan & Lampiran : Siswa hadir, Tidak hadir, Catatan tambahan, Lampiran
     |
     | Control types follow the design's component refs: Tanggal/Siswa = Input,
     | Kelas/Mapel/Jam = Select, Materi/Tujuan/Ringkasan/Catatan = Textarea.
     */
    use App\Support\JournalReferenceData;

    $isEdit = $journal !== null;
    $actionUrl = $isEdit ? route('guru.journals.update', $journal) : route('guru.journals.store');

    /*
     | Kelas, Mata pelajaran and Jam ke-/sesi come from the school's master data,
     | which has not been handed over yet (see config/journal.php). When the lists
     | are empty the form blocks submission and says so, rather than showing three
     | selects that look like the teacher simply forgot to choose.
     */
    $classes = JournalReferenceData::classes();
    $subjects = JournalReferenceData::subjects();
    $sessions = JournalReferenceData::sessions();
    $referenceReady = JournalReferenceData::ready();
    $missingReference = JournalReferenceData::missing();

    /*
     | A stored journal may carry a class, subject or session that is not in the
     | configured list — either it was saved while the list still had options, or
     | the school's data changed underneath it. Echoing that value keeps the form
     | truthful instead of showing a blank control, and keeps the value intact on
     | save. Nothing is invented: it comes from the record itself.
     |
     | Only the *stored* value is echoed. Old input is deliberately excluded: a
     | rejected forged value must not reappear as a selectable option. It shows
     | as a blank control with the validation message instead.
     */
    $withStored = function (array $options, mixed $stored): array {
        if (is_string($stored) && $stored !== '' && ! in_array($stored, $options, true)) {
            return array_merge([$stored], $options);
        }

        return $options;
    };

    /*
     | Repopulation helper. Order of precedence: the submitted value (after a
     | validation failure), then the stored record, then the caller's default.
     |
     | Dates are normalised to `Y-m-d` because `taught_on` is a Carbon instance
     | on a stored record and casting it straight into a `type="date"` value
     | would emit "2026-12-04 00:00:00" and blank the control.
     |
     | Backed enums (e.g. `learning_type`) are reduced to their scalar value for
     | the same reason: the cast returns an enum object, which would never match
     | an `<option value>`.
     */
    $value = function (string $key, mixed $default = null) use ($journal) {
        $old = old($key);

        if ($old !== null) {
            return $old;
        }

        $current = $journal?->{$key};

        if ($current instanceof \DateTimeInterface) {
            return $current->format('Y-m-d');
        }

        if ($current instanceof \BackedEnum) {
            return $current->value;
        }

        return $current ?? $default;
    };
@endphp

<form
    method="POST"
    action="{{ $actionUrl }}"
    enctype="multipart/form-data"
    class="flex flex-col gap-5"
    data-journal-form
>
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <div class="grid gap-5 lg:grid-cols-[minmax(0,648px)_minmax(0,1fr)] lg:items-start">
        {{-- Form Card --}}
        <div class="flex flex-col overflow-hidden rounded-md border border-border bg-surface">

            {{-- Section 1 — Informasi Pembelajaran (`lfIj9`) --}}
            <section class="flex flex-col gap-3.5 border-b border-border p-4 lg:p-5">
                <div class="flex items-center gap-2.5">
                    <div class="flex size-7 shrink-0 items-center justify-center rounded-sm bg-info-bg">
                        <span class="text-12 font-extrabold text-primary">1</span>
                    </div>
                    <div class="flex min-w-0 flex-1 flex-col">
                        <h2 class="text-16 font-bold text-ink">Informasi Pembelajaran</h2>
                        <p class="text-12 font-medium text-muted">Tanggal, kelas, dan sesi mengikuti jadwal mengajar.</p>
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <x-form-field label="Tanggal mengajar" for="taught_on" :required="true" :invalid="$errors->has('taught_on')" :helper="$errors->first('taught_on')">
                        <x-input
                            id="taught_on"
                            name="taught_on"
                            type="date"
                            icon="calendar"
                            :value="$value('taught_on')"
                            :invalid="$errors->has('taught_on')"
                        />
                    </x-form-field>

                    <x-form-field label="Kelas" for="class_name" :required="true" :invalid="$errors->has('class_name')" :helper="$errors->first('class_name')">
                        <x-select id="class_name" name="class_name" :invalid="$errors->has('class_name')" :disabled="! $referenceReady">
                            <option value="">{{ $referenceReady ? 'Pilih kelas' : 'Belum dikonfigurasi' }}</option>
                            @foreach ($withStored($classes, $journal?->class_name) as $class)
                                <option value="{{ $class }}" @selected($value('class_name') === $class)>{{ $class }}</option>
                            @endforeach
                        </x-select>
                    </x-form-field>

                    <x-form-field label="Mata pelajaran" for="subject" :required="true" :invalid="$errors->has('subject')" :helper="$errors->first('subject')">
                        <x-select id="subject" name="subject" :invalid="$errors->has('subject')" :disabled="! $referenceReady">
                            <option value="">{{ $referenceReady ? 'Pilih mata pelajaran' : 'Belum dikonfigurasi' }}</option>
                            @foreach ($withStored($subjects, $journal?->subject) as $subject)
                                <option value="{{ $subject }}" @selected($value('subject') === $subject)>{{ $subject }}</option>
                            @endforeach
                        </x-select>
                    </x-form-field>

                    <x-form-field label="Jam ke- / sesi" for="session" :required="true" :invalid="$errors->has('session')" :helper="$errors->first('session')">
                        <x-select id="session" name="session" :invalid="$errors->has('session')" :disabled="! $referenceReady">
                            <option value="">{{ $referenceReady ? 'Pilih sesi' : 'Belum dikonfigurasi' }}</option>
                            @foreach ($withStored($sessions, $journal?->session) as $session)
                                <option value="{{ $session }}" @selected($value('session') === $session)>{{ $session }}</option>
                            @endforeach
                        </x-select>
                    </x-form-field>

                    {{-- Jenis pembelajaran — JOURNIFY covers SMK theory and practice
                         sessions. One form for both, as the specification requires;
                         the choice is never restricted by class, subject or the
                         teacher's department. --}}
                    <div class="sm:col-span-2">
                        <x-form-field
                            label="Jenis pembelajaran"
                            for="learning_type"
                            :required="true"
                            :invalid="$errors->has('learning_type')"
                            :helper="$errors->first('learning_type') ?: 'Pilih Teori untuk pembelajaran di kelas, Praktik untuk kegiatan praktik siswa.'"
                        >
                            <x-select id="learning_type" name="learning_type" :invalid="$errors->has('learning_type')">
                                <option value="">Pilih jenis pembelajaran</option>
                                @foreach (\App\Enums\LearningType::cases() as $type)
                                    <option value="{{ $type->value }}" @selected($value('learning_type') === $type->value)>{{ $type->label() }}</option>
                                @endforeach
                            </x-select>
                        </x-form-field>
                    </div>
                </div>

                @unless ($referenceReady)
                    {{-- Empty state for missing master data. Reuses the design's
                         Alert component; no new visual language is introduced. --}}
                    <x-alert variant="warning" title="Data referensi belum dikonfigurasi">
                        Pilihan {{ implode(', ', $missingReference) }} belum tersedia, sehingga jurnal belum dapat disimpan atau dikirim.
                        Hubungi Kurikulum atau Tata Usaha untuk melengkapi data sekolah.
                    </x-alert>
                @endunless
            </section>

            {{-- Section 2 — Detail Materi & Kegiatan (`kltyj`) --}}
            <section class="flex flex-col gap-3.5 border-b border-border p-4 lg:p-5">
                <div class="flex items-center gap-2.5">
                    <div class="flex size-7 shrink-0 items-center justify-center rounded-sm bg-info-bg">
                        <span class="text-12 font-extrabold text-primary">2</span>
                    </div>
                    <div class="flex min-w-0 flex-1 flex-col">
                        <h2 class="text-16 font-bold text-ink">Detail Materi & Kegiatan</h2>
                        <p class="text-12 font-medium text-muted">Uraikan materi dan langkah kegiatan agar mudah ditinjau Kurikulum.</p>
                    </div>
                </div>

                <x-form-field label="Materi pokok" for="material" :required="true" :invalid="$errors->has('material')" :helper="$errors->first('material')">
                    <x-textarea id="material" name="material" :rows="3" :invalid="$errors->has('material')">{{ $value('material') }}</x-textarea>
                </x-form-field>

                <x-form-field label="Tujuan pembelajaran" for="objective" :required="true" :invalid="$errors->has('objective')" :helper="$errors->first('objective')">
                    <x-textarea id="objective" name="objective" :rows="4" :invalid="$errors->has('objective')">{{ $value('objective') }}</x-textarea>
                </x-form-field>

                <x-form-field label="Ringkasan kegiatan pembelajaran" for="activity_summary" :required="true" :invalid="$errors->has('activity_summary')" :helper="$errors->first('activity_summary')">
                    <x-textarea id="activity_summary" name="activity_summary" :rows="5" :invalid="$errors->has('activity_summary')">{{ $value('activity_summary') }}</x-textarea>
                </x-form-field>
            </section>

            {{-- Section 3 — Kehadiran, Catatan & Lampiran (`L8pyUJ`) --}}
            <section class="flex flex-col gap-3.5 p-4 lg:p-5">
                <div class="flex items-center gap-2.5">
                    <div class="flex size-7 shrink-0 items-center justify-center rounded-sm bg-info-bg">
                        <span class="text-12 font-extrabold text-primary">3</span>
                    </div>
                    <div class="flex min-w-0 flex-1 flex-col">
                        <h2 class="text-16 font-bold text-ink">Kehadiran, Catatan & Lampiran</h2>
                        <p class="text-12 font-medium text-muted">Lengkapi data kehadiran dan bukti pelaksanaan.</p>
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <x-form-field label="Siswa hadir" for="students_present" :required="true" :invalid="$errors->has('students_present')" :helper="$errors->first('students_present')">
                        <x-input
                            id="students_present"
                            name="students_present"
                            type="number"
                            icon="users"
                            :value="$value('students_present')"
                            :invalid="$errors->has('students_present')"
                        />
                    </x-form-field>

                    <x-form-field label="Tidak hadir" for="students_absent" :invalid="$errors->has('students_absent')" :helper="$errors->first('students_absent')">
                        <x-input
                            id="students_absent"
                            name="students_absent"
                            type="number"
                            icon="user"
                            :value="$value('students_absent', 0)"
                            :invalid="$errors->has('students_absent')"
                        />
                    </x-form-field>
                </div>

                <x-form-field label="Catatan tambahan" for="notes" :invalid="$errors->has('notes')" :helper="$errors->first('notes')">
                    <x-textarea id="notes" name="notes" :rows="3" :invalid="$errors->has('notes')">{{ $value('notes') }}</x-textarea>
                </x-form-field>

                {{-- Lampiran — "Upload / empty" `l54Wxr` + "Upload / uploaded" `XHGU2` --}}
                <div class="flex flex-col gap-2">
                    <label for="attachments" class="text-12 font-bold text-ink">Lampiran dokumentasi</label>

                    @if ($journal && $journal->attachments->isNotEmpty())
                        <div class="flex flex-col gap-2 rounded-md border border-border-strong bg-surface-2 p-4">
                            @foreach ($journal->attachments as $attachment)
                                <div class="flex items-center gap-2.5">
                                    <x-icon name="file-text" :size="18" class="shrink-0 text-ver-fg" />
                                    <div class="flex min-w-0 flex-1 flex-col">
                                        <p class="truncate text-13 font-bold text-ink">{{ $attachment->original_name }}</p>
                                        <p class="text-12 font-medium text-muted">{{ $attachment->humanSize() }} · Diunggah {{ $attachment->created_at->locale('id')->translatedFormat('j M Y') }}</p>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <div class="flex flex-col gap-2.5 rounded-md border border-border-strong bg-surface-2 p-4">
                        <div class="flex items-center gap-3">
                            <div class="flex size-10 shrink-0 items-center justify-center rounded-md border border-border bg-surface">
                                <x-icon name="upload" :size="20" class="text-primary" />
                            </div>
                            <div class="flex min-w-0 flex-1 flex-col">
                                <p class="text-13 font-bold text-ink">{{ $journal && $journal->attachments->isNotEmpty() ? 'Tambah lampiran' : 'Unggah lampiran' }}</p>
                                <p class="text-12 font-medium text-muted">Foto kegiatan atau dokumen · JPG, PNG, PDF, atau video · maks. 5 MB</p>
                            </div>
                        </div>

                        <input
                            id="attachments"
                            name="attachments[]"
                            type="file"
                            multiple
                            accept=".jpg,.jpeg,.png,.pdf,.mp4,.mov"
                            class="block w-full cursor-pointer rounded-btn border border-border-strong bg-surface p-2 text-12 font-medium text-ink-2 file:mr-3 file:cursor-pointer file:rounded-sm file:border-0 file:bg-info-bg file:px-3 file:py-1.5 file:text-12 file:font-bold file:text-primary"
                        />

                        @error('attachments.*')
                            <p class="text-12 font-bold text-danger">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </section>
        </div>

        {{-- Aside — Summary Card + Flow Card (`i28WN`) --}}
        <div class="flex flex-col gap-3">
            <div class="flex flex-col gap-3 rounded-md border border-border bg-surface p-5">
                <p class="text-16 font-bold text-ink">Ringkasan jurnal</p>

                <div class="flex items-center gap-2">
                    <span class="min-w-0 flex-1 text-12 font-medium text-muted">Status saat ini</span>
                    <span class="shrink-0 text-12 font-bold text-ink">{{ $journal?->status->label() ?? 'Belum disimpan' }}</span>
                </div>
                <div class="flex items-center gap-2">
                    <span class="min-w-0 flex-1 text-12 font-medium text-muted">Nomor jurnal</span>
                    <span class="shrink-0 text-12 font-bold text-ink">{{ $journal?->number ?? 'Dibuat saat disimpan' }}</span>
                </div>
                @if ($journal)
                    <div class="flex items-center gap-2">
                        <span class="min-w-0 flex-1 text-12 font-medium text-muted">Diajukan</span>
                        <span class="shrink-0 text-12 font-bold text-ink">{{ $journal->submitted_at?->locale('id')->translatedFormat('j M Y') ?? 'Belum diajukan' }}</span>
                    </div>
                    @if ($journal->reviewer)
                        <div class="flex items-center gap-2">
                            <span class="min-w-0 flex-1 text-12 font-medium text-muted">Ditinjau oleh</span>
                            <span class="shrink-0 text-12 font-bold text-ink">{{ $journal->reviewer->name }}</span>
                        </div>
                    @endif
                    <div class="flex items-center gap-2">
                        <span class="min-w-0 flex-1 text-12 font-medium text-muted">Terakhir diubah</span>
                        <span class="shrink-0 text-12 font-bold text-ink">{{ $journal->updated_at->locale('id')->translatedFormat('j M Y, H.i') }}</span>
                    </div>
                @endif

                {{-- "Status Note" urfrZ — the design's explicit save ≠ submit copy. --}}
                <x-alert variant="info" title="Simpan ≠ kirim ulang">
                    Simpan perubahan tidak mengubah status. Status berubah hanya setelah Anda menekan tombol kirim.
                </x-alert>
            </div>

            <div class="flex flex-col gap-2.5 rounded-md border border-border bg-surface p-5">
                <p class="text-16 font-bold text-ink">Alur verifikasi</p>
                @foreach ([
                    ['key' => 'draf', 'label' => 'Disimpan guru'],
                    ['key' => 'waiting', 'label' => 'Diajukan ke Kurikulum'],
                    ['key' => 'revision', 'label' => 'Dikembalikan dengan catatan'],
                    ['key' => 'resubmitted', 'label' => 'Dikirim ulang oleh guru'],
                    ['key' => 'verified', 'label' => 'Masuk arsip Tata Usaha'],
                ] as $step)
                    <div class="flex items-center gap-2">
                        <x-badge :status="$step['key']" />
                        <span class="min-w-0 flex-1 text-12 font-medium text-muted">{{ $step['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Form Actions (`B8I9m2`) — sticky on mobile so the CTA is always reachable. --}}
    <div class="flex flex-col gap-2.5 rounded-md border border-border bg-surface-2 p-4 sm:flex-row sm:items-center sm:justify-end">
        <p class="flex items-start gap-2 text-12 font-semibold text-info sm:mr-auto sm:max-w-md">
            <x-icon name="info" :size="16" class="mt-0.5 shrink-0" />
            <span>
                @if ($mode === 'revision')
                    Simpan perubahan mempertahankan status Perlu Revisi. Kirim ulang mengirim jurnal ke antrean Kurikulum.
                @else
                    Simpan sebagai Draf menyimpan tanpa mengirim. Kirim untuk Verifikasi mengirim jurnal ke antrean Kurikulum.
                @endif
            </span>
        </p>

        {{-- Mobile: primary first (`Ta0DC`); desktop: secondary first (`B8I9m2`).
             When the reference data is missing the actions are disabled: the
             server would refuse the request anyway, and letting the teacher fill
             a whole form only to be rejected is worse than saying so up front. --}}
        <div class="flex flex-col gap-2.5 sm:flex-row">
            @if ($mode === 'revision')
                <x-button type="submit" name="action" value="save" variant="secondary" icon="save" class="order-2 sm:order-1" :disabled="! $referenceReady">Simpan perubahan</x-button>
                <x-button type="submit" name="action" value="submit" variant="primary" icon="send" class="order-1 sm:order-2" :disabled="! $referenceReady">Kirim ulang untuk verifikasi</x-button>
            @else
                <x-button type="submit" name="action" value="save" variant="secondary" icon="save" class="order-2 sm:order-1" :disabled="! $referenceReady">Simpan sebagai Draf</x-button>
                <x-button type="submit" name="action" value="submit" variant="primary" icon="send" class="order-1 sm:order-2" :disabled="! $referenceReady">Kirim untuk Verifikasi</x-button>
            @endif
        </div>
    </div>
</form>