<?php

namespace App\Support;

use App\Enums\JournalStatus;
use App\Models\Journal;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * PHASE 3 — the numbers behind frame `ftW0c` / `W0bn1m`.
 *
 * All figures come from the teacher's own journals. The design's progress card
 * defines the rule explicitly:
 *
 *   "3 dari 6 jurnal yang diajukan sudah terverifikasi. 1 draf belum diajukan
 *    dan tidak dihitung dalam progres."
 *
 * so drafts are excluded from the progress denominator. The percentage is the
 * verified count over the submitted count, rounded to a whole number.
 */
class GuruDashboardSummary
{
    public int $draf = 0;

    public int $queue = 0;

    public int $revision = 0;

    public int $verified = 0;

    public int $submitted = 0;

    public int $total = 0;

    /** @var Collection<int, Journal> */
    public Collection $latest;

    /**
     * The journal the revision alert points at, if any.
     */
    public ?Journal $revisionJournal = null;

    public function __construct(User $teacher)
    {
        $base = Journal::query()->ownedBy($teacher);

        $this->total = (clone $base)->count();

        $counts = (clone $base)
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $this->draf = (int) ($counts[JournalStatus::Draf->value] ?? 0);
        $this->queue = (int) ($counts[JournalStatus::MenungguVerifikasi->value] ?? 0)
            + (int) ($counts[JournalStatus::DikirimUlang->value] ?? 0);
        $this->revision = (int) ($counts[JournalStatus::PerluRevisi->value] ?? 0);
        $this->verified = (int) ($counts[JournalStatus::Terverifikasi->value] ?? 0);

        $this->submitted = $this->total - $this->draf;

        $this->latest = (clone $base)
            ->orderByDesc('taught_on')
            ->orderByDesc('id')
            ->limit(4)
            ->get();

        $this->revisionJournal = (clone $base)
            ->where('status', JournalStatus::PerluRevisi)
            ->orderByDesc('reviewed_at')
            ->orderByDesc('taught_on')
            ->first();
    }

    /**
     * Whole-number completion percentage of the journals already submitted.
     */
    public function progressPercent(): int
    {
        if ($this->submitted === 0) {
            return 0;
        }

        return (int) round($this->verified / $this->submitted * 100);
    }
}