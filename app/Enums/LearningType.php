<?php

namespace App\Enums;

/**
 * PHASE 3 — jenis pembelajaran.
 *
 * JOURNIFY is a journal for SMK, where a session is either theory or practice.
 * This is an attribute of the journal entry, deliberately NOT of the class,
 * the subject, the teacher's account or their department: a teacher may teach
 * both theory and practice, in any class, across any department. Nothing here
 * restricts what a given teacher is allowed to choose.
 *
 * The same single form is used for both, as the specification requires — this
 * value only records which kind of session the entry describes.
 */
enum LearningType: string
{
    case Teori = 'teori';
    case Praktik = 'praktik';

    /**
     * Label shown in the form and the journal detail.
     */
    public function label(): string
    {
        return match ($this) {
            self::Teori => 'Teori',
            self::Praktik => 'Praktik',
        };
    }

    /**
     * Shown under the control, so the teacher knows what belongs in the
     * summary for each kind of session.
     */
    public function guidance(): string
    {
        return match ($this) {
            self::Teori => 'Pembelajaran di kelas: konsep, pembahasan, dan latihan.',
            self::Praktik => 'Kegiatan praktik siswa: alat/bahan, langkah kerja, dan hasil.',
        };
    }
}