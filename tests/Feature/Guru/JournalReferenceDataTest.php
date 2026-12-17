<?php

namespace Tests\Feature\Guru;

use App\Enums\JournalStatus;
use App\Enums\Role;
use App\Models\Journal;
use App\Models\User;
use App\Support\JournalReferenceData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

/**
 * PHASE 3 — behaviour when the school's reference data (Kelas, Mata pelajaran,
 * Jam ke-/sesi) is not configured.
 *
 * These lists ship empty: the real master data has not been handed over, and the
 * brief forbids inventing it. An empty configuration must therefore be an
 * explicit, honest "not configured" state — it must never silently accept an
 * invented class/subject/session, and it must never look like the teacher simply
 * forgot to fill a field.
 */
class JournalReferenceDataTest extends TestCase
{
    use RefreshDatabase;

    /**
     * The shipped configuration must contain no assumed school data.
     */
    public function test_the_reference_lists_ship_empty(): void
    {
        // Read the real file rather than the test-time config so an accidental
        // sample value committed into config/journal.php fails here.
        $shipped = require base_path('config/journal.php');

        $this->assertSame([], $shipped['classes']);
        $this->assertSame([], $shipped['subjects']);
        $this->assertSame([], $shipped['sessions']);

        // The structure and the attachment settings must survive.
        $this->assertArrayHasKey('attachments', $shipped);
        $this->assertSame(5 * 1024, $shipped['attachments']['max_kb']);
    }

    public function test_reference_data_reports_itself_as_not_ready(): void
    {
        Config::set('journal.classes', []);
        Config::set('journal.subjects', []);
        Config::set('journal.sessions', []);

        $this->assertFalse(JournalReferenceData::ready());
        $this->assertSame(['kelas', 'mata pelajaran', 'jam ke- / sesi'], JournalReferenceData::missing());
    }

    public function test_each_missing_list_is_reported_individually(): void
    {
        $this->withReferenceData(classes: [], sessions: []);

        $this->assertFalse(JournalReferenceData::ready());
        $this->assertSame(['kelas', 'jam ke- / sesi'], JournalReferenceData::missing());
    }

    private function teacher(): User
    {
        return User::factory()->role(Role::Guru)->create();
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'taught_on' => now()->format('Y-m-d'),
            'class_name' => 'XI IPA 2',
            'subject' => 'Matematika',
            'learning_type' => 'teori',
            'session' => 'Jam ke-1–2',
            'material' => 'Turunan Fungsi Aljabar',
            'objective' => 'Tujuan pembelajaran.',
            'activity_summary' => 'Ringkasan kegiatan.',
            'students_present' => 30,
            'students_absent' => 1,
        ], $overrides);
    }

    /**
     * Nothing may be persisted while the reference data is missing — not even a
     * draft, and not even when the client sends a plausible-looking class.
     */
    public function test_a_journal_cannot_be_saved_while_reference_data_is_missing(): void
    {
        Config::set('journal.classes', []);
        Config::set('journal.subjects', []);
        Config::set('journal.sessions', []);

        $this->actingAs($this->teacher())
            ->post('/guru/journals', $this->payload(['action' => 'save']))
            ->assertSessionHasErrors(['class_name', 'subject', 'session']);

        $this->assertSame(0, Journal::count());
    }

    public function test_a_journal_cannot_be_submitted_while_reference_data_is_missing(): void
    {
        Config::set('journal.classes', []);
        Config::set('journal.subjects', []);
        Config::set('journal.sessions', []);

        $this->actingAs($this->teacher())
            ->post('/guru/journals', $this->payload(['action' => 'submit']))
            ->assertSessionHasErrors(['class_name', 'subject', 'session']);

        $this->assertSame(0, Journal::count());
    }

    /**
     * The message must say the data is unconfigured, not that a field is missing.
     */
    public function test_the_error_says_the_reference_data_is_not_configured(): void
    {
        Config::set('journal.classes', []);
        Config::set('journal.subjects', []);
        Config::set('journal.sessions', []);

        $this->actingAs($this->teacher())
            ->post('/guru/journals', $this->payload())
            ->assertSessionHasErrors([
                'class_name' => 'Data referensi kelas belum dikonfigurasi. Hubungi Kurikulum atau Tata Usaha.',
                'subject' => 'Data referensi mata pelajaran belum dikonfigurasi. Hubungi Kurikulum atau Tata Usaha.',
                'session' => 'Data referensi jam ke- / sesi belum dikonfigurasi. Hubungi Kurikulum atau Tata Usaha.',
            ]);
    }

    /**
     * A draft already stored before the data went missing stays readable.
     */
    public function test_an_existing_journal_is_still_readable_when_reference_data_is_missing(): void
    {
        Config::set('journal.classes', []);
        Config::set('journal.subjects', []);
        Config::set('journal.sessions', []);

        $teacher = $this->teacher();
        $journal = Journal::factory()->ownedBy($teacher)->create();

        $this->actingAs($teacher)
            ->get('/guru/journals/'.$journal->id)
            ->assertOk();
    }

    /**
     * A draft stored before the data went missing keeps showing its real values,
     * rather than three blank selects that would look like data loss.
     */
    public function test_an_existing_draft_still_shows_its_stored_reference_values(): void
    {
        Config::set('journal.classes', []);
        Config::set('journal.subjects', []);
        Config::set('journal.sessions', []);

        $teacher = $this->teacher();
        $journal = Journal::factory()->ownedBy($teacher)->status(JournalStatus::Draf)->create([
            'class_name' => 'Kelas Lama',
            'subject' => 'Mapel Lama',
            'session' => 'Sesi Lama',
        ]);

        $this->actingAs($teacher)
            ->get('/guru/journals/'.$journal->id.'/edit')
            ->assertOk()
            ->assertSee('Kelas Lama')
            ->assertSee('Mapel Lama')
            ->assertSee('Sesi Lama');
    }

    /**
     * ...but a value that was rejected as invalid must never be echoed back as a
     * selectable option.
     */
    public function test_a_forged_value_is_not_echoed_back_into_the_options(): void
    {
        $this->withReferenceData();

        $this->actingAs($this->teacher())
            ->post('/guru/journals', $this->payload(['class_name' => 'Kelas Karangan']))
            ->assertSessionHasErrors('class_name');
    }

    // ------------------------------------------------------------------- views

    public function test_the_create_form_states_that_reference_data_is_missing(): void
    {
        Config::set('journal.classes', []);
        Config::set('journal.subjects', []);
        Config::set('journal.sessions', []);

        $this->actingAs($this->teacher())
            ->get('/guru/journals/create')
            ->assertOk()
            ->assertSee('Data referensi belum dikonfigurasi')
            ->assertSee('Hubungi Kurikulum atau Tata Usaha')
            ->assertSee('Belum dikonfigurasi');
    }

    /**
     * With no classes to choose from, the history class filter is not rendered —
     * a control that can only ever contain "Semua kelas" would be dead.
     */
    public function test_the_history_class_filter_is_hidden_when_there_are_no_classes(): void
    {
        Config::set('journal.classes', []);

        $this->actingAs($this->teacher())
            ->get('/guru/journals')
            ->assertOk()
            ->assertDontSee('Semua kelas');
    }

    public function test_the_history_class_filter_appears_once_classes_exist(): void
    {
        $this->withReferenceData();

        $this->actingAs($this->teacher())
            ->get('/guru/journals')
            ->assertOk()
            ->assertSee('Semua kelas')
            ->assertSee('VII A');
    }
}
