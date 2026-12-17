<?php

namespace App\Models;

use App\Enums\JournalStatus;
use App\Enums\LearningType;
use Database\Factories\JournalFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * PHASE 3 — a teacher's journal entry.
 *
 * Status changes go through the explicit transition methods below rather than
 * any mass assignment, so the workflow in the brief can only advance the way
 * the specification defines. Controllers never write `status` directly.
 */
class Journal extends Model
{
    /** @use HasFactory<JournalFactory> */
    use HasFactory;

    /**
     * Fields a teacher may persist. `status`, `reviewer_id`, `review_note` and
     * the timestamps are deliberately absent — they are workflow state, not
     * user input.
     *
     * @var list<string>
     */
    protected $fillable = [
        'number',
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
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'taught_on' => 'date',
            'status' => JournalStatus::class,
            'learning_type' => LearningType::class,
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'verified_at' => 'datetime',
            'students_present' => 'integer',
            'students_absent' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(JournalAttachment::class);
    }

    /**
     * Ownership scope. Every teacher-facing query goes through this so a
     * journal can never be read or written across accounts.
     */
    public function scopeOwnedBy(Builder $query, User $user): Builder
    {
        return $query->where('user_id', $user->getKey());
    }

    /**
     * "Kelas · Mata pelajaran" — the combined column the design draws in both
     * the dashboard table and the mobile cards.
     */
    public function classSubject(): string
    {
        return $this->class_name.' · '.$this->subject;
    }

    public function canBeEditedByTeacher(): bool
    {
        return $this->status->isEditableByTeacher();
    }

    /**
     * First submission: Draf → Menunggu Verifikasi.
     *
     * The record is handed to Kurikulum. Refused once verified, because a
     * verified journal is archived.
     */
    public function submitForVerification(): void
    {
        $this->transitionTo(JournalStatus::MenungguVerifikasi);
        $this->submitted_at = now();
    }

    /**
     * Always allow a save while the journal is still editable. Saving never
     * changes status — the design is explicit ("Simpan perubahan mempertahankan
     * status Perlu Revisi"). A verified journal is the only refusal.
     */
    public function assertEditableByTeacher(): void
    {
        if (! $this->canBeEditedByTeacher()) {
            throw new \DomainException('Jurnal yang sudah terverifikasi tidak dapat diubah.');
        }
    }

    /**
     * Resubmission after a revision: Perlu Revisi → Dikirim Ulang.
     *
     * This is the only transition the brief defines for a returned journal
     * (rule 5). It is a separate state from Menunggu Verifikasi so Kurikulum can
     * tell a resubmission apart from a first submission.
     */
    public function resubmit(): void
    {
        $this->transitionTo(JournalStatus::DikirimUlang);
        $this->submitted_at = now();
    }

    /**
     * Keep the legal transitions in one place. Anything not listed is a
     * programming error, not a user error.
     *
     * Only the two teacher-side transitions the brief defines are listed.
     * `perlu_revisi` is produced by the Kurikulum module (PHASE 4) and is not a
     * target here; `menunggu_verifikasi` and `dikirim_ulang` are terminal from
     * the teacher's side until Kurikulum acts.
     */
    protected function transitionTo(JournalStatus $target): void
    {
        $allowed = match ($this->status) {
            JournalStatus::Draf => [JournalStatus::MenungguVerifikasi],
            JournalStatus::PerluRevisi => [JournalStatus::DikirimUlang],
            JournalStatus::MenungguVerifikasi => [],
            JournalStatus::DikirimUlang => [],
            JournalStatus::Terverifikasi => [],
        };

        if (! in_array($target, $allowed, true)) {
            throw new \DomainException(
                "Transisi {$this->status->value} → {$target->value} tidak diizinkan."
            );
        }

        $this->status = $target;
    }
}