<?php

namespace App\Http\Requests\Guru;

use App\Enums\JournalStatus;
use App\Enums\LearningType;
use App\Enums\Role;
use App\Models\Journal;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * PHASE 3 — validation for creating, saving and submitting a journal.
 *
 * All rules are server-side. The client gets the same option lists for
 * convenience, but the `in:` rules below are what actually bound the values, so
 * a forged class/subject/session cannot be persisted.
 *
 * Fields match frame `Ftvlb` / `Q19Gy` exactly. "Tugas" and "Materi selanjutnya"
 * from the brief are confirmed out of scope (not in the design), and the
 * "Catatan tambahan" empty-value rule mirrors the design's own validation
 * message: "Lengkapi catatan tambahan atau hapus spasi kosong sebelum menyimpan."
 */
class JournalRequest extends FormRequest
{
    /**
     * The two actions the design puts on the form. `save` never changes status;
     * `submit` is the transition.
     */
    public const ACTION_SAVE = 'save';

    public const ACTION_SUBMIT = 'submit';

    public function authorize(): bool
    {
        $user = $this->user();

        if ($user === null) {
            return false;
        }

        // Form Request validation runs before the controller, so record-level
        // rules are asserted here as well — otherwise a malformed payload aimed
        // at a foreign or archived journal would answer 302 (validation) instead
        // of 403. JournalPolicy remains the authoritative check in the
        // controller; this only makes the refusal fail closed and earlier.
        $journal = $this->existingJournal();

        if ($journal === null) {
            return true;
        }

        return $user->role === Role::Guru
            && $journal->user_id === $user->getKey()
            && ! $this->isLocked();
    }

    /**
     * Which of the two form buttons was pressed.
     *
     * Defaults to `save` so an unexpected value can never silently submit a
     * journal for verification.
     */
    public function action(): string
    {
        return $this->input('action') === self::ACTION_SUBMIT
            ? self::ACTION_SUBMIT
            : self::ACTION_SAVE;
    }

    /**
     * A reference field (kelas / mata pelajaran / sesi) may either keep the
     * journal's stored value or take a value from the configured list.
     *
     * The rule the specification fixes:
     *   - a stored value that is no longer in the list may be kept as-is;
     *   - any *changed* value must come from the official configuration;
     *   - while the configuration is empty, nothing new can be accepted, and the
     *     message says so rather than implying the teacher forgot a field.
     *
     * "Keep the stored value" is only honoured for a journal the signed-in
     * teacher actually owns. Without that check, a request against someone
     * else's record could be validated against *their* stored values before the
     * policy refuses it; the policy would still answer 403, but the comparison
     * should not be reachable at all.
     *
     * @return list<mixed>
     */
    protected function referenceRule(string $field, string $key, string $label): array
    {
        $options = config('journal.'.$key, []);
        $options = is_array($options) ? $options : [];

        $journal = $this->existingJournal();
        $ownsJournal = $journal !== null && $this->user()?->getKey() === $journal->user_id;

        return [
            'required',
            'string',
            function (string $attribute, mixed $value, \Closure $fail) use ($options, $journal, $ownsJournal, $field, $label): void {
                // Unchanged value on the teacher's own journal — always allowed,
                // even if the school's list no longer contains it.
                if ($ownsJournal && is_string($value) && $value === $journal->{$field}) {
                    return;
                }

                if ($options === []) {
                    $fail("Data referensi {$label} belum dikonfigurasi. Hubungi Kurikulum atau Tata Usaha.");

                    return;
                }

                if (! is_string($value) || ! in_array($value, $options, true)) {
                    $fail(ucfirst($label).' tidak dikenali. Pilih dari daftar yang tersedia.');
                }
            },
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $maxKb = (int) config('journal.attachments.max_kb');
        $mimes = config('journal.attachments.mimes');

        return [
            'taught_on' => ['required', 'date', 'before_or_equal:today'],
            'class_name' => $this->referenceRule('class_name', 'classes', 'kelas'),
            'subject' => $this->referenceRule('subject', 'subjects', 'mata pelajaran'),
            'session' => $this->referenceRule('session', 'sessions', 'jam ke- / sesi'),

            // Jenis pembelajaran is one closed choice on the same form; it is
            // never restricted by class, subject or the teacher's department.
            'learning_type' => ['required', Rule::enum(LearningType::class)],

            'material' => ['required', 'string', 'max:2000'],
            'objective' => ['required', 'string', 'max:2000'],
            'activity_summary' => ['required', 'string', 'max:5000'],

            'students_present' => ['required', 'integer', 'min:0', 'max:100'],
            'students_absent' => ['nullable', 'integer', 'min:0', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],

            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['file', 'mimes:'.implode(',', $mimes), 'max:'.$maxKb],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'taught_on.required' => 'Tanggal mengajar wajib diisi.',
            'taught_on.before_or_equal' => 'Tanggal mengajar tidak boleh melewati hari ini.',
            'class_name.required' => 'Kelas wajib dipilih.',
            'subject.required' => 'Mata pelajaran wajib dipilih.',
            'session.required' => 'Jam ke- / sesi wajib dipilih.',

            'learning_type.required' => 'Jenis pembelajaran wajib dipilih.',
            'learning_type.enum' => 'Jenis pembelajaran harus Teori atau Praktik.',

            'material.required' => 'Materi pokok wajib diisi.',
            'objective.required' => 'Tujuan pembelajaran wajib diisi.',
            'activity_summary.required' => 'Ringkasan kegiatan wajib diisi.',

            'students_present.required' => 'Jumlah siswa hadir wajib diisi.',
            'students_present.integer' => 'Jumlah siswa hadir harus berupa angka.',
            'students_present.max' => 'Jumlah siswa hadir tidak masuk akal.',
            'students_absent.integer' => 'Jumlah siswa tidak hadir harus berupa angka.',

            'notes.max' => 'Lengkapi catatan tambahan atau hapus spasi kosong sebelum menyimpan.',

            'attachments.max' => 'Maksimal 5 lampiran per jurnal.',
            'attachments.*.mimes' => 'Lampiran harus berupa JPG, PNG, PDF, atau video.',
            'attachments.*.max' => 'Ukuran lampiran melebihi 5 MB. Perkecil file lalu unggah ulang.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'taught_on' => 'tanggal mengajar',
            'class_name' => 'kelas',
            'subject' => 'mata pelajaran',
            'learning_type' => 'jenis pembelajaran',
            'session' => 'jam ke- / sesi',
            'material' => 'materi pokok',
            'objective' => 'tujuan pembelajaran',
            'activity_summary' => 'ringkasan kegiatan',
            'students_present' => 'jumlah siswa hadir',
            'students_absent' => 'jumlah siswa tidak hadir',
            'notes' => 'catatan tambahan',
            'attachments' => 'lampiran',
        ];
    }

    /**
     * Teacher-side fields only. Anything workflow-related is not accepted from
     * the request at all, so a crafted payload cannot set status or ownership.
     *
     * @return array<string, mixed>
     */
    public function journalData(): array
    {
        return $this->safe()->only([
            'taught_on',
            'class_name',
            'subject',
            'learning_type',
            'session',
            'material',
            'objective',
            'activity_summary',
            'students_present',
            'students_absent',
            'notes',
        ]);
    }

    /**
     * @return list<\Illuminate\Http\UploadedFile>
     */
    public function attachmentFiles(): array
    {
        return array_values($this->file('attachments', []) ?? []);
    }

    /**
     * Whether this submission is a fresh record or an edit of an existing one.
     */
    public function existingJournal(): ?Journal
    {
        $journal = $this->route('journal');

        return $journal instanceof Journal ? $journal : null;
    }

    /**
     * A verified journal is archived: the teacher must not be able to send it
     * anywhere. Checked before validation so the HTTP layer answers 403 rather
     * than a validation error.
     */
    public function isLocked(): bool
    {
        $journal = $this->existingJournal();

        return $journal !== null && $journal->status === JournalStatus::Terverifikasi;
    }
}