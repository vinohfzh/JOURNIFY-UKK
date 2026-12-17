<?php

namespace App\Http\Controllers\Guru;

use App\Actions\JournalCreator;
use App\Enums\JournalStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Guru\JournalRequest;
use App\Models\Journal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * PHASE 3 — create, view, edit and submit a teacher's own journals.
 *
 * Frames: `Ftvlb` / `Q19Gy` (the form, drawn in its revision state) and the
 * "Form State / baru" + "Form State / draf" specimens that define the create and
 * draft modes of the same screen.
 *
 * The two form modes the design defines are kept distinct in behaviour but share
 * one screen and one validator:
 *
 *   create  → "Simpan sebagai Draf" / "Kirim untuk Verifikasi"
 *   draft   → "Simpan sebagai Draf" / "Kirim untuk Verifikasi"
 *   revision→ "Simpan Perubahan"   / "Kirim Ulang untuk Verifikasi"
 *             ("Simpan perubahan mempertahankan status Perlu Revisi.")
 *
 * Ownership and the verified-lock are enforced by JournalPolicy; every query is
 * scoped to the authenticated teacher as well, so a missing policy check could
 * not widen access.
 */
class JournalController extends Controller
{
    /**
     * GET /guru/journals/create — the blank form ("Form State / baru" `M37e5`).
     */
    public function create(Request $request): View
    {
        return view('guru.journals.create', [
            'journal' => null,
            'mode' => 'create',
        ]);
    }

    /**
     * POST /guru/journals — save a new journal as a draft or submit it.
     */
    public function store(JournalRequest $request, JournalCreator $creator): RedirectResponse
    {
        $submit = $request->action() === JournalRequest::ACTION_SUBMIT;

        $journal = $creator->handle(
            $request->user(),
            $request->journalData(),
            $request->attachmentFiles(),
            $submit,
        );

        // The design's toast copy for a submitted journal: "Jurnal dikirim ulang /
        // Jurnal masuk antrean verifikasi." — for a first submission the same
        // meaning applies, so the redirect carries the outcome to the index.
        return redirect()
            ->route('guru.journals.show', $journal)
            ->with('status', $submit ? 'journal-submitted' : 'journal-drafted');
    }

    /**
     * GET /guru/journals/{journal} — read-only detail of one journal.
     */
    public function show(Request $request, Journal $journal): View
    {
        Gate::authorize('view', $journal);

        return view('guru.journals.show', [
            'journal' => $journal->load('attachments', 'reviewer'),
        ]);
    }

    /**
     * GET /guru/journals/{journal}/edit — the form for a draft or a revision.
     */
    public function edit(Request $request, Journal $journal): View|RedirectResponse
    {
        Gate::authorize('update', $journal);

        $mode = match ($journal->status) {
            JournalStatus::PerluRevisi => 'revision',
            JournalStatus::Draf => 'draft',
            default => 'edit',
        };

        return view('guru.journals.edit', [
            'journal' => $journal->load('attachments', 'reviewer'),
            'mode' => $mode,
        ]);
    }

    /**
     * PUT /guru/journals/{journal} — save changes, or submit/resubmit.
     *
     *   save   → status unchanged (the design's rule: "Simpan perubahan
     *            mempertahankan status Perlu Revisi")
     *   submit → Draf            becomes Menunggu Verifikasi
     *            Perlu Revisi    becomes Dikirim Ulang
     *
     * A journal already in the verification queue has no teacher transition, so
     * "submit" there is treated as a plain save rather than an invented state.
     */
    public function update(JournalRequest $request, Journal $journal, JournalCreator $creator): RedirectResponse
    {
        Gate::authorize('save', $journal);

        // A verified journal is still refused here even if a future caller
        // forgets the policy: the rule lives with the record.
        $journal->assertEditableByTeacher();

        $action = $request->action();

        $journal->fill($request->journalData());

        \Illuminate\Support\Facades\DB::transaction(function () use ($journal, $action) {
            if ($action === JournalRequest::ACTION_SUBMIT) {
                match ($journal->status) {
                    JournalStatus::Draf => $journal->submitForVerification(),
                    JournalStatus::PerluRevisi => $journal->resubmit(),
                    // Already queued — nothing to transition.
                    default => null,
                };
            }

            $journal->save();
        });

        $this->storeAttachments($journal, $request);

        return redirect()
            ->route('guru.journals.show', $journal)
            ->with('status', $action === JournalRequest::ACTION_SUBMIT ? 'journal-submitted' : 'journal-saved');
    }

    /**
     * Persist newly uploaded files for an existing journal.
     */
    protected function storeAttachments(Journal $journal, JournalRequest $request): void
    {
        foreach ($request->attachmentFiles() as $file) {
            $journal->attachments()->create([
                'disk' => 'local',
                'path' => $file->store('journals/'.now()->format('Y/m'), 'local'),
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => (string) $file->getMimeType(),
                'size' => (int) $file->getSize(),
            ]);
        }
    }
}