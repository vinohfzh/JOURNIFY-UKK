<?php

namespace App\Actions;

use App\Enums\JournalStatus;
use App\Models\Journal;
use App\Models\User;
use App\Support\JournalNumber;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * PHASE 3 — create a journal and optionally submit it.
 *
 * This is the single write path for a new record, so the design's two create
 * modes ("Form State / baru" `M37e5` and "Form State / draf" `co0UM`) behave
 * identically:
 *
 *   submit = false → status stays Draf            ("Simpan sebagai Draf")
 *   submit = true  → a record is created and its status becomes
 *                    Menunggu Verifikasi          ("Kirim untuk Verifikasi")
 *
 * Both run in one transaction: the journal row, its reference number, its
 * attachments and its first status are committed together or not at all. Files
 * are written before the transaction so a failed commit can roll them back cleanly.
 */
class JournalCreator
{
    /**
     * @param  array<string, mixed>  $data  validated journal fields
     * @param  list<UploadedFile>  $attachments
     */
    public function handle(User $teacher, array $data, array $attachments = [], bool $submit = false): Journal
    {
        // Store files first; if the transaction below fails we delete them again.
        $stored = [];

        try {
            foreach ($attachments as $file) {
                $stored[] = $this->store($file);
            }

            $journal = DB::transaction(function () use ($teacher, $data, $stored, $submit) {
                $journal = new Journal($data);

                // Ownership and identity are assigned from the authenticated
                // account, never from submitted input.
                $journal->user_id = $teacher->getKey();
                $journal->number = JournalNumber::next();
                $journal->status = JournalStatus::Draf;

                if ($submit) {
                    // Draf → Menunggu Verifikasi is a legal transition, so it can
                    // be expressed with the model's own guard.
                    $journal->status = JournalStatus::MenungguVerifikasi;
                    $journal->submitted_at = now();
                }

                $journal->save();

                foreach ($stored as $meta) {
                    $journal->attachments()->create($meta);
                }

                return $journal;
            });
        } catch (\Throwable $e) {
            foreach ($stored as $meta) {
                Storage::disk($meta['disk'])->delete($meta['path']);
            }

            throw $e;
        }

        return $journal;
    }

    /**
     * @return array{disk: string, path: string, original_name: string, mime_type: string, size: int}
     */
    protected function store(UploadedFile $file): array
    {
        // The private disk keeps documentation off the public web root; files
        // are served later through an authorized controller, never a raw URL.
        $disk = 'local';

        return [
            'disk' => $disk,
            'path' => $file->store('journals/'.now()->format('Y/m'), $disk),
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => (string) $file->getMimeType(),
            'size' => (int) $file->getSize(),
        ];
    }
}