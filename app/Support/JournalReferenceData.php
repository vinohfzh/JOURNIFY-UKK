<?php

namespace App\Support;

/**
 * PHASE 3 — access to the journal reference data (Kelas, Mata pelajaran, Jam
 * ke-/sesi).
 *
 * These lists are empty until the school hands over real master data; see the
 * NEEDS DECISION note in config/journal.php. Every reader goes through this
 * class so "configured" means the same thing in the validator, the form and the
 * history filter.
 */
class JournalReferenceData
{
    /**
     * @return list<string>
     */
    public static function classes(): array
    {
        return self::options('classes');
    }

    /**
     * @return list<string>
     */
    public static function subjects(): array
    {
        return self::options('subjects');
    }

    /**
     * @return list<string>
     */
    public static function sessions(): array
    {
        return self::options('sessions');
    }

    /**
     * The human labels of any lists that have no options yet.
     *
     * @return list<string>
     */
    public static function missing(): array
    {
        $missing = [];

        foreach (['classes' => 'kelas', 'subjects' => 'mata pelajaran', 'sessions' => 'jam ke- / sesi'] as $key => $label) {
            if (self::options($key) === []) {
                $missing[] = $label;
            }
        }

        return $missing;
    }

    /**
     * Whether every reference list has at least one option.
     */
    public static function ready(): bool
    {
        return self::missing() === [];
    }

    /**
     * @return list<string>
     */
    protected static function options(string $key): array
    {
        $options = config('journal.'.$key, []);

        if (! is_array($options)) {
            return [];
        }

        return array_values(array_filter($options, static fn (mixed $option): bool => is_string($option) && $option !== ''));
    }
}