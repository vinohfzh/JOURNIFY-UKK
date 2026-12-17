<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * PHASE 3 — one uploaded file attached to a journal.
 *
 * Only metadata is persisted; the bytes live on the configured disk under a
 * path that is meaningless on its own. The controller never trusts a submitted
 * filename or MIME type — both are recorded from the validated upload.
 */
class JournalAttachment extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'disk',
        'path',
        'original_name',
        'mime_type',
        'size',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'size' => 'integer',
        ];
    }

    public function journal(): BelongsTo
    {
        return $this->belongsTo(Journal::class);
    }

    /**
     * Human-readable size for the "1,4 MB" style meta line in the design.
     */
    public function humanSize(): string
    {
        $size = $this->size;

        if ($size >= 1024 * 1024) {
            return number_format($size / 1024 / 1024, 1, ',', '.').' MB';
        }

        return number_format(max(1, (int) round($size / 1024)), 0, ',', '.').' KB';
    }
}