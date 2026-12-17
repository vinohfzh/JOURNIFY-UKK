<?php

namespace Tests\Feature\Guru;

use App\Enums\JournalStatus;
use App\Enums\Role;
use App\Models\Journal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * PHASE 3 — a teacher must never reach another teacher's journal.
 *
 * Brief §3C: "Jangan tampilkan atau izinkan Guru mengakses jurnal milik Guru
 * lain." Enforced in two independent places — the ownership scope on every
 * query and JournalPolicy on every record action — and both are exercised here
 * so a regression in either one is caught.
 */
class JournalIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Validation runs before the controller, so the update attempt below must
        // get past the validator to prove the *policy* is what refuses it.
        $this->withReferenceData();
    }

    private function teachers(): array
    {
        return [
            User::factory()->role(Role::Guru)->create(['name' => 'Guru Satu']),
            User::factory()->role(Role::Guru)->create(['name' => 'Guru Dua']),
        ];
    }

    public function test_another_teachers_journal_is_not_readable(): void
    {
        [$guruA, $guruB] = $this->teachers();
        $journal = Journal::factory()->ownedBy($guruB)->create(['material' => 'Materi rahasia B']);

        $this->actingAs($guruA)
            ->get('/guru/journals/'.$journal->id)
            ->assertForbidden();
    }

    public function test_another_teachers_journal_is_not_editable(): void
    {
        [$guruA, $guruB] = $this->teachers();
        $journal = Journal::factory()->ownedBy($guruB)->status(JournalStatus::Draf)->create();

        $this->actingAs($guruA)
            ->get('/guru/journals/'.$journal->id.'/edit')
            ->assertForbidden();
    }

    public function test_another_teachers_journal_cannot_be_updated(): void
    {
        [$guruA, $guruB] = $this->teachers();
        $journal = Journal::factory()->ownedBy($guruB)->create(['material' => 'Materi asli B']);

        $this->actingAs($guruA)
            ->put('/guru/journals/'.$journal->id, [
                'taught_on' => now()->format('Y-m-d'),
                'class_name' => 'VII A',
                'subject' => 'Matematika',
                'learning_type' => 'teori',
                'session' => 'Jam ke-1–2',
                'material' => 'Dibajak A',
                'objective' => 'Tujuan',
                'activity_summary' => 'Ringkasan',
                'students_present' => 1,
                'action' => 'save',
            ])
            ->assertForbidden();

        $this->assertSame('Materi asli B', $journal->fresh()->material);
    }

    /**
     * The history list must not leak another teacher's rows at all.
     */
    public function test_history_lists_only_the_signed_in_teachers_journals(): void
    {
        [$guruA, $guruB] = $this->teachers();

        Journal::factory()->ownedBy($guruA)->create(['material' => 'Milik A']);
        Journal::factory()->ownedBy($guruB)->create(['material' => 'Milik B']);

        $this->actingAs($guruA)
            ->get('/guru/journals')
            ->assertOk()
            ->assertSee('Milik A')
            ->assertDontSee('Milik B');
    }

    /**
     * Search must not become an escape hatch: a matching term on another
     * teacher's journal must still return nothing.
     */
    public function test_search_cannot_reach_another_teachers_journal(): void
    {
        [$guruA, $guruB] = $this->teachers();

        Journal::factory()->ownedBy($guruB)->create(['material' => 'Kata kunci unik abcxyz']);

        $this->actingAs($guruA)
            ->get('/guru/journals?q=abcxyz')
            ->assertOk()
            ->assertDontSee('Kata kunci unik abcxyz')
            ->assertSee('Tidak ada hasil untuk filter ini');
    }

    /**
     * Dashboard counters and the latest list are per-teacher too.
     */
    public function test_dashboard_summary_is_scoped_to_the_signed_in_teacher(): void
    {
        [$guruA, $guruB] = $this->teachers();

        Journal::factory()->ownedBy($guruB)->verified()->count(5)->create();
        Journal::factory()->ownedBy($guruB)->create(['material' => 'Materi guru B']);

        $response = $this->actingAs($guruA)->get('/guru/dashboard')->assertOk();

        // Guru A has no journals: the verified counter must read 0, not 5.
        $response->assertSee('Belum ada jurnal');
        $response->assertDontSee('Materi guru B');
    }

    public function test_a_kurikulum_account_cannot_reach_a_guru_journal(): void
    {
        [, $guruB] = $this->teachers();
        $kurikulum = User::factory()->role(Role::Kurikulum)->create();
        $journal = Journal::factory()->ownedBy($guruB)->create();

        // Role middleware refuses before the policy is even consulted.
        $this->actingAs($kurikulum)
            ->get('/guru/journals/'.$journal->id)
            ->assertRedirect(route('errors.403'));
    }
}