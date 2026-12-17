<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Journal;
use App\Models\User;

/**
 * PHASE 3 — journal authorization.
 *
 * Two independent rules, both enforced server-side:
 *   1. Only the owning teacher can see or change a journal (brief §3C:
 *      "Jangan tampilkan atau izinkan Guru mengakses jurnal milik Guru lain").
 *   2. A verified journal is read-only for the teacher (brief §4 rule 6).
 *
 * Kurikulum/TU access is intentionally absent — those modules belong to later
 * phases, and inventing their permissions now would pre-empt a business decision.
 */
class JournalPolicy
{
    /**
     * Any view of the record — list, detail, edit form.
     */
    public function view(User $user, Journal $journal): bool
    {
        return $this->owns($user, $journal);
    }

    /**
     * Opening the edit form is allowed while the journal is still editable.
     */
    public function update(User $user, Journal $journal): bool
    {
        return $this->owns($user, $journal) && $journal->canBeEditedByTeacher();
    }

    /**
     * Saving changes (draft save or resubmit) shares the update rule.
     */
    public function save(User $user, Journal $journal): bool
    {
        return $this->update($user, $journal);
    }

    /**
     * Only the teacher who owns the record, and only for the Guru role. A
     * Kurikulum or TU account that somehow reached this policy is refused.
     */
    protected function owns(User $user, Journal $journal): bool
    {
        return $user->role === Role::Guru
            && $journal->user_id === $user->getKey();
    }
}