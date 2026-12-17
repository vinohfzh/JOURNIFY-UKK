<?php

namespace App\Enums;

/**
 * PHASE 3 — the five journal states fixed by the brief and drawn in the design.
 *
 * The values are the exact strings the specification names (`draf`,
 * `menunggu_verifikasi`, `perlu_revisi`, `dikirim_ulang`, `terverifikasi`).
 * The design's badge component uses shorter internal keys (draf / waiting /
 * revision / resubmitted / verified); `badgeKey()` is the single place that maps
 * between the two so no view has to know both vocabularies.
 *
 * Workflow (brief §4), implemented by App\Models\Journal:
 *   draf               → menunggu_verifikasi   (teacher submits)
 *   menunggu_verifikasi→ perlu_revisi          (Kurikulum asks for changes — PHASE 4)
 *   perlu_revisi       → dikirim_ulang         (teacher fixes and resubmits)
 *   terverifikasi      → terminal, no teacher edits
 *
 * No other transition is defined, and none is invented here.
 */
enum JournalStatus: string
{
    case Draf = 'draf';
    case MenungguVerifikasi = 'menunggu_verifikasi';
    case PerluRevisi = 'perlu_revisi';
    case DikirimUlang = 'dikirim_ulang';
    case Terverifikasi = 'terverifikasi';

    /**
     * Human label used in the UI, matching the Badge copy in the design.
     */
    public function label(): string
    {
        return match ($this) {
            self::Draf => 'Draf',
            self::MenungguVerifikasi => 'Menunggu Verifikasi',
            self::PerluRevisi => 'Perlu Revisi',
            self::DikirimUlang => 'Dikirim Ulang',
            self::Terverifikasi => 'Terverifikasi',
        };
    }

    /**
     * Key understood by the `<x-badge>` component.
     */
    public function badgeKey(): string
    {
        return match ($this) {
            self::Draf => 'draf',
            self::MenungguVerifikasi => 'waiting',
            self::PerluRevisi => 'revision',
            self::DikirimUlang => 'resubmitted',
            self::Terverifikasi => 'verified',
        };
    }

    /**
     * The teacher may edit content while the journal has not been verified.
     *
     * A verified journal is locked for the teacher (brief §4 rule 6). Every
     * other state remains editable — including while it sits in the review
     * queue, because the design's own note says saving keeps the current
     * status rather than reverting it.
     */
    public function isEditableByTeacher(): bool
    {
        return $this !== self::Terverifikasi;
    }

    /**
     * States that count as "already submitted" for the dashboard progress
     * figure. A draft is explicitly excluded by the design caption
     * ("1 draf belum diajukan dan tidak dihitung dalam progres").
     */
    public function isSubmitted(): bool
    {
        return $this !== self::Draf;
    }

    /**
     * Queue states the dashboard groups under "Antrean verifikasi".
     */
    public function isInReviewQueue(): bool
    {
        return $this === self::MenungguVerifikasi || $this === self::DikirimUlang;
    }
}