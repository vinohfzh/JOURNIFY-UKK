<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * PHASE 3 — sequential journal reference numbers ("JR-0149").
 *
 * The design shows a short, human-quotable reference on the form summary and in
 * the revision copy, so the number must be stable once created.
 *
 * Generation runs inside the caller's transaction and locks the journals table's
 * max id so two concurrent creates cannot read the same "next" number. The
 * unique index on `journals.number` is the final backstop.
 */
class JournalNumber
{
    public const PREFIX = 'JR-';

    /**
     * Next number in the sequence, e.g. JR-0150.
     *
     * Must be called inside a transaction (JournalCreator does).
     */
    public static function next(): string
    {
        $lastId = (int) DB::table('journals')->lockForUpdate()->max('id');

        return self::format($lastId + 1);
    }

    public static function format(int $sequence): string
    {
        return self::PREFIX.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }
}