<?php

namespace Tests\Feature\Guru;

use App\Enums\JournalStatus;
use App\Enums\Role;
use App\Models\Journal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * PHASE 3 — the journal workflow defined in brief §4.
 *
 *   draf → menunggu_verifikasi → (Kurikulum) perlu_revisi → dikirim_ulang
 *   terverifikasi is terminal for the teacher.
 *
 * Saving must never move a record; only an explicit submit does. These tests
 * exercise that through HTTP, not by calling the model directly, so the whole
 * request path is covered.
 */
class JournalWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Submitting a journal requires the school's reference data; these tests
        // are about the workflow, so the options are declared here. The
        // unconfigured state has its own tests in JournalReferenceDataTest.
        $this->withReferenceData();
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
            'objective' => 'Siswa dapat menentukan turunan fungsi aljabar.',
            'activity_summary' => "1. Pendahuluan\n2. Inti\n3. Penutup",
            'students_present' => 30,
            'students_absent' => 2,
            'notes' => 'Praktikum berjalan lancar.',
        ], $overrides);
    }

    // ---------------------------------------------------------------- create

    public function test_save_as_draft_persists_status_draf(): void
    {
        $teacher = $this->teacher();

        $response = $this->actingAs($teacher)->post('/guru/journals', $this->payload([
            'action' => 'save',
        ]));

        $journal = Journal::firstOrFail();

        $this->assertSame(JournalStatus::Draf, $journal->status);
        $this->assertNull($journal->submitted_at);
        $this->assertSame($teacher->getKey(), $journal->user_id);
        $this->assertStringStartsWith('JR-', $journal->number);

        $response->assertRedirect(route('guru.journals.show', $journal))
            ->assertSessionHas('status', 'journal-drafted');
    }

    public function test_submit_creates_a_record_and_moves_it_to_the_queue(): void
    {
        $teacher = $this->teacher();

        $this->actingAs($teacher)->post('/guru/journals', $this->payload([
            'action' => 'submit',
        ]))->assertSessionHas('status', 'journal-submitted');

        $journal = Journal::firstOrFail();

        // Specimen `M37e5`: "Record dibuat lalu status menjadi Menunggu Verifikasi."
        $this->assertSame(JournalStatus::MenungguVerifikasi, $journal->status);
        $this->assertNotNull($journal->submitted_at);
    }

    public function test_an_unknown_action_cannot_submit_a_journal(): void
    {
        $this->actingAs($this->teacher())->post('/guru/journals', $this->payload([
            'action' => 'kirim-saja',
        ]));

        // Anything other than the exact submit token falls back to saving.
        $this->assertSame(JournalStatus::Draf, Journal::firstOrFail()->status);
    }

    public function test_workflow_fields_cannot_be_injected_by_the_client(): void
    {
        $teacher = $this->teacher();

        $this->actingAs($teacher)->post('/guru/journals', $this->payload([
            'action' => 'save',
            'status' => 'terverifikasi',
            'user_id' => User::factory()->create()->getKey(),
            'number' => 'JR-9999',
        ]));

        $journal = Journal::firstOrFail();

        $this->assertSame(JournalStatus::Draf, $journal->status);
        $this->assertSame($teacher->getKey(), $journal->user_id);
        $this->assertNotSame('JR-9999', $journal->number);
    }

    public function test_number_is_unique_across_journals(): void
    {
        $teacher = $this->teacher();

        foreach ([1, 2, 3] as $i) {
            $this->actingAs($teacher)->post('/guru/journals', $this->payload([
                'action' => 'save',
                'material' => 'Materi '.$i,
            ]));
        }

        $numbers = Journal::pluck('number');

        $this->assertCount(3, $numbers);
        $this->assertCount(3, $numbers->unique());
    }

    // ------------------------------------------------------------------ edit

    public function test_saving_a_draft_keeps_it_a_draft(): void
    {
        $teacher = $this->teacher();
        $journal = Journal::factory()->ownedBy($teacher)->status(JournalStatus::Draf)->create();

        $this->actingAs($teacher)->put('/guru/journals/'.$journal->id, $this->payload([
            'action' => 'save',
            'material' => 'Materi diperbarui',
        ]))->assertSessionHas('status', 'journal-saved');

        $journal->refresh();

        $this->assertSame(JournalStatus::Draf, $journal->status);
        $this->assertSame('Materi diperbarui', $journal->material);
    }

    /**
     * Rule 4 + the design's own note: "Simpan perubahan mempertahankan status
     * Perlu Revisi."
     */
    public function test_saving_a_revision_keeps_it_in_needs_revision(): void
    {
        $teacher = $this->teacher();
        $journal = Journal::factory()->ownedBy($teacher)->returned()->create();

        $this->actingAs($teacher)->put('/guru/journals/'.$journal->id, $this->payload([
            'action' => 'save',
        ]));

        $this->assertSame(JournalStatus::PerluRevisi, $journal->fresh()->status);
    }

    /**
     * Rule 5 — the resubmission transition.
     */
    public function test_resubmitting_a_revision_moves_it_to_resubmitted(): void
    {
        $teacher = $this->teacher();
        $journal = Journal::factory()->ownedBy($teacher)->returned()->create();

        $this->actingAs($teacher)->put('/guru/journals/'.$journal->id, $this->payload([
            'action' => 'submit',
        ]))->assertSessionHas('status', 'journal-submitted');

        $this->assertSame(JournalStatus::DikirimUlang, $journal->fresh()->status);
    }

    public function test_first_submission_of_a_draft_moves_it_to_the_queue(): void
    {
        $teacher = $this->teacher();
        $journal = Journal::factory()->ownedBy($teacher)->status(JournalStatus::Draf)->create();

        $this->actingAs($teacher)->put('/guru/journals/'.$journal->id, $this->payload([
            'action' => 'submit',
        ]));

        $this->assertSame(JournalStatus::MenungguVerifikasi, $journal->fresh()->status);
    }

    /**
     * A journal already in the queue has no teacher transition, so "submit"
     * must not invent one.
     */
    public function test_submitting_a_queued_journal_does_not_change_its_status(): void
    {
        $teacher = $this->teacher();
        $journal = Journal::factory()->ownedBy($teacher)->status(JournalStatus::MenungguVerifikasi)->create();

        $this->actingAs($teacher)->put('/guru/journals/'.$journal->id, $this->payload([
            'action' => 'submit',
        ]));

        $this->assertSame(JournalStatus::MenungguVerifikasi, $journal->fresh()->status);
    }

    // -------------------------------------------------------------- verified

    /**
     * Rule 6 — a verified journal is archived and locked for the teacher.
     */
    public function test_verified_journal_cannot_be_opened_for_editing(): void
    {
        $teacher = $this->teacher();
        $journal = Journal::factory()->ownedBy($teacher)->verified()->create();

        $this->actingAs($teacher)
            ->get('/guru/journals/'.$journal->id.'/edit')
            ->assertForbidden();
    }

    public function test_verified_journal_cannot_be_updated(): void
    {
        $teacher = $this->teacher();
        $journal = Journal::factory()->ownedBy($teacher)->verified()->create();

        $this->actingAs($teacher)
            ->put('/guru/journals/'.$journal->id, $this->payload(['material' => 'Diubah paksa']))
            ->assertForbidden();

        $this->assertNotSame('Diubah paksa', $journal->fresh()->material);
    }

    public function test_verified_journal_is_still_readable(): void
    {
        $teacher = $this->teacher();
        $journal = Journal::factory()->ownedBy($teacher)->verified()->create();

        $this->actingAs($teacher)
            ->get('/guru/journals/'.$journal->id)
            ->assertOk()
            ->assertSee('Terverifikasi')
            ->assertSee('tidak dapat diubah');
    }
}