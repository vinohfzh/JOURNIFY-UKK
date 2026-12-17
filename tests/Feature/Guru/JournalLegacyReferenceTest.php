<?php

namespace Tests\Feature\Guru;

use App\Enums\JournalStatus;
use App\Enums\LearningType;
use App\Enums\Role;
use App\Models\Journal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

/**
 * PHASE 3 (final correction) — editing a journal whose stored reference values
 * are no longer in the configured lists.
 *
 * The agreed rule:
 *   - class / subject / session already stored may be kept unchanged;
 *   - a changed value must come from the official configuration;
 *   - a new, unrecognised value is never accepted;
 *   - this only applies to the signed-in teacher's own journal;
 *   - verified journals stay locked.
 *
 * Every case goes through HTTP so the whole validation path is covered — the
 * rule is enforced in JournalRequest, not by what the dropdown offers.
 */
class JournalLegacyReferenceTest extends TestCase
{
    use RefreshDatabase;

    private function teacher(): User
    {
        return User::factory()->role(Role::Guru)->create();
    }

    /**
     * A journal stored with values that are NOT in the configured lists.
     */
    private function legacyJournal(User $teacher, array $overrides = []): Journal
    {
        return Journal::factory()->ownedBy($teacher)->create(array_merge([
            'class_name' => 'Kelas Lama',
            'subject' => 'Mapel Lama',
            'session' => 'Sesi Lama',
            'material' => 'Materi lama',
            'status' => JournalStatus::Draf,
        ], $overrides));
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'taught_on' => now()->format('Y-m-d'),
            'class_name' => 'Kelas Lama',
            'subject' => 'Mapel Lama',
            'session' => 'Sesi Lama',
            'learning_type' => 'teori',
            'material' => 'Materi diperbarui',
            'objective' => 'Tujuan pembelajaran.',
            'activity_summary' => 'Ringkasan kegiatan.',
            'students_present' => 30,
            'students_absent' => 1,
            'action' => 'save',
        ], $overrides);
    }

    // ------------------------------------------------- keep the stored values

    /**
     * The list is empty, yet the teacher must still be able to save changes to
     * the rest of the form without touching class/subject/session.
     */
    public function test_stored_reference_values_can_be_kept_when_the_list_is_empty(): void
    {
        Config::set('journal.classes', []);
        Config::set('journal.subjects', []);
        Config::set('journal.sessions', []);

        $teacher = $this->teacher();
        $journal = $this->legacyJournal($teacher);

        $this->actingAs($teacher)
            ->put('/guru/journals/'.$journal->id, $this->payload(['material' => 'Materi baru']))
            ->assertSessionHasNoErrors();

        $fresh = $journal->fresh();

        $this->assertSame('Materi baru', $fresh->material);
        $this->assertSame('Kelas Lama', $fresh->class_name);
        $this->assertSame('Mapel Lama', $fresh->subject);
        $this->assertSame('Sesi Lama', $fresh->session);
    }

    /**
     * A subset may be changed — but with an empty list nothing may be replaced.
     * Swapping the class while the list is empty must be refused, even though the
     * other two are kept.
     */
    public function test_a_changed_value_is_refused_when_the_list_is_empty(): void
    {
        Config::set('journal.classes', []);
        Config::set('journal.subjects', []);
        Config::set('journal.sessions', []);

        $teacher = $this->teacher();
        $journal = $this->legacyJournal($teacher);

        $this->actingAs($teacher)
            ->put('/guru/journals/'.$journal->id, $this->payload(['class_name' => 'Kelas Lain']))
            ->assertSessionHasErrors('class_name');

        $this->assertSame('Kelas Lama', $journal->fresh()->class_name);
    }

    // -------------------------------------------------------- configured list

    /**
     * Once the list exists, a changed value must come from it.
     */
    public function test_a_changed_value_must_come_from_the_configured_list(): void
    {
        $this->withReferenceData();

        $teacher = $this->teacher();
        $journal = $this->legacyJournal($teacher);

        // In the list → accepted.
        $this->actingAs($teacher)
            ->put('/guru/journals/'.$journal->id, $this->payload(['class_name' => 'VII A']))
            ->assertSessionHasNoErrors();

        $this->assertSame('VII A', $journal->fresh()->class_name);
    }

    public function test_a_changed_value_outside_the_configured_list_is_refused(): void
    {
        $this->withReferenceData();

        $teacher = $this->teacher();
        $journal = $this->legacyJournal($teacher);

        $this->actingAs($teacher)
            ->put('/guru/journals/'.$journal->id, $this->payload([
                'class_name' => 'Kelas Karangan',
                'subject' => 'Mapel Karangan',
                'session' => 'Sesi Karangan',
            ]))
            ->assertSessionHasErrors(['class_name', 'subject', 'session']);

        $fresh = $journal->fresh();

        $this->assertSame('Kelas Lama', $fresh->class_name);
        $this->assertSame('Mapel Lama', $fresh->subject);
        $this->assertSame('Sesi Lama', $fresh->session);
    }

    /**
     * A stored value that is no longer in the list can still be kept even when
     * the list exists — the school's data may have changed underneath the row.
     */
    public function test_an_obsolete_stored_value_can_be_kept_even_when_a_list_exists(): void
    {
        $this->withReferenceData();

        $teacher = $this->teacher();
        $journal = $this->legacyJournal($teacher);

        $this->actingAs($teacher)
            ->put('/guru/journals/'.$journal->id, $this->payload())
            ->assertSessionHasNoErrors();

        $this->assertSame('Kelas Lama', $journal->fresh()->class_name);
    }

    // -------------------------------------------------------------- ownership

    /**
     * "Keep the stored value" must never be reachable for another teacher's row.
     */
    public function test_another_teachers_journal_cannot_use_the_keep_rule(): void
    {
        $teacher = $this->teacher();
        $other = $this->teacher();
        $journal = $this->legacyJournal($other);

        $this->actingAs($teacher)
            ->put('/guru/journals/'.$journal->id, $this->payload())
            ->assertForbidden();

        $this->assertSame('Kelas Lama', $journal->fresh()->class_name);
    }

    /**
     * A foreign journal is refused before validation, so even a malformed payload
     * gets 403 rather than a validation redirect.
     */
    public function test_a_foreign_journal_is_refused_before_validation(): void
    {
        $teacher = $this->teacher();
        $journal = $this->legacyJournal($this->teacher());

        $this->actingAs($teacher)
            ->put('/guru/journals/'.$journal->id, ['action' => 'save'])
            ->assertForbidden();
    }

    // ---------------------------------------------------------------- verified

    /**
     * Rule 6 is unchanged: a verified journal cannot be edited at all, even by
     * its owner, and the keep-the-stored-value rule does not reopen it.
     */
    public function test_a_verified_journal_is_still_locked_for_its_owner(): void
    {
        Config::set('journal.classes', []);
        Config::set('journal.subjects', []);
        Config::set('journal.sessions', []);

        $teacher = $this->teacher();
        $journal = $this->legacyJournal($teacher, ['status' => JournalStatus::Terverifikasi]);

        $this->actingAs($teacher)
            ->put('/guru/journals/'.$journal->id, $this->payload())
            ->assertForbidden();

        $this->assertSame('Materi lama', $journal->fresh()->material);
    }

    // ----------------------------------------------------------- learning type

    public function test_learning_type_is_persisted_for_a_new_journal(): void
    {
        $this->withReferenceData();

        $teacher = $this->teacher();

        $this->actingAs($teacher)->post('/guru/journals', $this->payload([
            'class_name' => 'VII A',
            'subject' => 'Matematika',
            'session' => 'Jam ke-1–2',
            'learning_type' => 'praktik',
        ]))->assertSessionHasNoErrors();

        $this->assertSame(LearningType::Praktik, Journal::firstOrFail()->learning_type);
    }

    public function test_learning_type_is_required(): void
    {
        $this->withReferenceData();

        $payload = $this->payload();
        unset($payload['learning_type']);

        $this->actingAs($this->teacher())
            ->post('/guru/journals', $payload)
            ->assertSessionHasErrors('learning_type');

        $this->assertSame(0, Journal::count());
    }

    public function test_an_unknown_learning_type_is_refused(): void
    {
        $this->withReferenceData();

        $this->actingAs($this->teacher())
            ->post('/guru/journals', $this->payload([
                'class_name' => 'VII A',
                'subject' => 'Matematika',
                'session' => 'Jam ke-1–2',
                'learning_type' => 'campuran',
            ]))
            ->assertSessionHasErrors('learning_type');

        $this->assertSame(0, Journal::count());
    }

    /**
     * Theory and practice share one form and one record shape: the same fields
     * are persisted for both, with no separate flow.
     */
    public function test_both_learning_types_persist_the_same_fields(): void
    {
        $this->withReferenceData();

        $teacher = $this->teacher();

        foreach (['teori', 'praktik'] as $type) {
            $this->actingAs($teacher)->post('/guru/journals', $this->payload([
                'class_name' => 'VII A',
                'subject' => 'Matematika',
                'session' => 'Jam ke-1–2',
                'learning_type' => $type,
                'material' => 'Materi '.$type,
                'activity_summary' => 'Ringkasan '.$type,
            ]))->assertSessionHasNoErrors();
        }

        $journals = Journal::all();

        $this->assertCount(2, $journals);
        $this->assertSame(LearningType::Teori, $journals[0]->learning_type);
        $this->assertSame(LearningType::Praktik, $journals[1]->learning_type);
        $this->assertSame('Materi praktik', $journals[1]->material);
        $this->assertSame('Ringkasan praktik', $journals[1]->activity_summary);
    }
}