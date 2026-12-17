<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Config;

abstract class TestCase extends BaseTestCase
{
    /**
     * Declare the school's reference data for a test.
     *
     * PHASE 3 — config('journal.classes' | 'subjects' | 'sessions') ships EMPTY:
     * the real master data has not been handed over, and the brief forbids
     * inventing it (see the NEEDS DECISION note in config/journal.php). Tests
     * that exercise a form submission therefore have to state the options they
     * expect, which keeps "the app behaves correctly when configured" separate
     * from "the app blocks when not configured" (JournalReferenceDataTest).
     *
     * The values are test fixtures, not school data.
     *
     * @param  list<string>|null  $classes
     * @param  list<string>|null  $subjects
     * @param  list<string>|null  $sessions
     */
    protected function withReferenceData(
        ?array $classes = null,
        ?array $subjects = null,
        ?array $sessions = null,
    ): void {
        Config::set('journal.classes', $classes ?? self::TEST_CLASSES);
        Config::set('journal.subjects', $subjects ?? self::TEST_SUBJECTS);
        Config::set('journal.sessions', $sessions ?? self::TEST_SESSIONS);
    }

    /** @var list<string> */
    public const TEST_CLASSES = ['VII A', 'VIII B', 'IX A', 'XI IPA 2'];

    /** @var list<string> */
    public const TEST_SUBJECTS = ['Matematika', 'Bahasa Indonesia', 'IPA'];

    /** @var list<string> */
    public const TEST_SESSIONS = ['Jam ke-1–2', 'Jam ke-3–4', 'Jam ke-5–6'];
}
