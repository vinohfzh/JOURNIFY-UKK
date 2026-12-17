<?php

namespace App\Http\Controllers\Guru;

use App\Enums\JournalStatus;
use App\Http\Controllers\Controller;
use App\Models\Journal;
use App\Support\JournalReferenceData;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * PHASE 3 — Riwayat Jurnal (frames `iG0H2` desktop, `Rzqvq` mobile).
 *
 * Filters follow the design exactly: search, status, class and period. The
 * brief also asks for a subject filter; the design has none, and its search
 * placeholder ("Cari materi atau mata pelajaran…") already covers the subject,
 * so search matches subject as well as material.
 *
 * Every query is scoped to the authenticated teacher.
 */
class JournalIndexController extends Controller
{
    public function __invoke(Request $request): View
    {
        $teacher = $request->user();

        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'status' => (string) $request->query('status', ''),
            'class' => (string) $request->query('class', ''),
            'period' => (string) $request->query('period', ''),
        ];

        $query = Journal::query()->ownedBy($teacher)->with('attachments');

        $this->applySearch($query, $filters['q']);
        $this->applyStatus($query, $filters['status']);
        $this->applyClass($query, $filters['class']);
        $this->applyPeriod($query, $filters['period']);

        $journals = $query
            ->orderByDesc('taught_on')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('guru.journals.index', [
            'journals' => $journals,
            'filters' => $filters,
            'hasFilters' => $this->hasFilters($filters),
            'periodLabel' => $this->periodLabel($filters['period']),
        ]);
    }

    /**
     * Search covers material and subject, matching the design's placeholder.
     */
    protected function applySearch(Builder $query, string $term): void
    {
        if ($term === '') {
            return;
        }

        $like = '%'.$term.'%';

        $query->where(function (Builder $q) use ($like) {
            $q->where('material', 'like', $like)
                ->orWhere('subject', 'like', $like)
                ->orWhere('class_name', 'like', $like);
        });
    }

    protected function applyStatus(Builder $query, string $status): void
    {
        if ($status === '' || JournalStatus::tryFrom($status) === null) {
            return;
        }

        $query->where('status', $status);
    }

    protected function applyClass(Builder $query, string $class): void
    {
        // Only a class from the configured list is honoured. The list is empty
        // until the school's master data is handed over, in which case no class
        // filter can be applied at all.
        if ($class === '' || ! in_array($class, JournalReferenceData::classes(), true)) {
            return;
        }

        $query->where('class_name', $class);
    }

    /**
     * "Desember 2026" style period filter, compared on the teaching date.
     */
    protected function applyPeriod(Builder $query, string $period): void
    {
        if (! preg_match('/^(\d{4})-(\d{2})$/', $period, $m)) {
            return;
        }

        [$year, $month] = [(int) $m[1], (int) $m[2]];

        if ($month < 1 || $month > 12) {
            return;
        }

        $query->whereYear('taught_on', $year)->whereMonth('taught_on', $month);
    }

    /**
     * @param  array<string, string>  $filters
     */
    protected function hasFilters(array $filters): bool
    {
        return $filters['q'] !== ''
            || $filters['status'] !== ''
            || $filters['class'] !== ''
            || $filters['period'] !== '';
    }

    /**
     * Human label for the active period, or null when none is applied.
     */
    protected function periodLabel(string $period): ?string
    {
        if (! preg_match('/^(\d{4})-(\d{2})$/', $period, $m)) {
            return null;
        }

        $months = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        $month = (int) $m[2];

        return ($months[$month] ?? $m[2]).' '.$m[1];
    }
}