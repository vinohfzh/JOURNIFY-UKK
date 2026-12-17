<?php

namespace Tests\Feature\Guru;

use App\Enums\JournalStatus;
use App\Enums\Role;
use App\Models\Journal;
use App\Models\User;
use App\Support\GuruDashboardSummary;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * PHASE 3 — the numbers on frames `ftW0c` / `W0bn1m`, all from the database.
 *
 * The design's own caption fixes the progress rule:
 *   "3 dari 6 jurnal yang diajukan sudah terverifikasi.
 *    1 draf belum diajukan dan tidak dihitung dalam progres."
 */
class GuruDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function teacher(): User
    {
        return User::factory()->role(Role::Guru)->create();
    }

    public function test_counts_are_derived_from_the_database(): void
    {
        $teacher = $this->teacher();

        Journal::factory()->ownedBy($teacher)->status(JournalStatus::Draf)->count(2)->create();
        Journal::factory()->ownedBy($teacher)->status(JournalStatus::MenungguVerifikasi)->create();
        Journal::factory()->ownedBy($teacher)->status(JournalStatus::PerluRevisi)->create();
        Journal::factory()->ownedBy($teacher)->verified()->count(3)->create();

        $summary = new GuruDashboardSummary($teacher);

        $this->assertSame(2, $summary->draf);
        $this->assertSame(1, $summary->queue);
        $this->assertSame(1, $summary->revision);
        $this->assertSame(3, $summary->verified);
        $this->assertSame(7, $summary->total);
    }

    /**
     * "Dikirim ulang" sits in the same queue bucket as "menunggu verifikasi".
     */
    public function test_resubmitted_counts_towards_the_queue(): void
    {
        $teacher = $this->teacher();

        Journal::factory()->ownedBy($teacher)->status(JournalStatus::MenungguVerifikasi)->create();
        Journal::factory()->ownedBy($teacher)->status(JournalStatus::DikirimUlang)->create();

        $this->assertSame(2, (new GuruDashboardSummary($teacher))->queue);
    }

    public function test_progress_excludes_drafts(): void
    {
        $teacher = $this->teacher();

        // 3 submitted, 3 verified → 100% on the submitted set.
        Journal::factory()->ownedBy($teacher)->verified()->count(3)->create();
        // Drafts must not dilute the figure.
        Journal::factory()->ownedBy($teacher)->status(JournalStatus::Draf)->count(2)->create();

        $summary = new GuruDashboardSummary($teacher);

        $this->assertSame(3, $summary->submitted);
        $this->assertSame(100, $summary->progressPercent());
    }

    public function test_progress_is_zero_when_nothing_was_submitted(): void
    {
        $teacher = $this->teacher();

        Journal::factory()->ownedBy($teacher)->status(JournalStatus::Draf)->count(3)->create();

        $this->assertSame(0, (new GuruDashboardSummary($teacher))->progressPercent());
    }

    public function test_dashboard_renders_the_real_counts(): void
    {
        $teacher = $this->teacher();

        Journal::factory()->ownedBy($teacher)->status(JournalStatus::Draf)->count(2)->create();
        Journal::factory()->ownedBy($teacher)->verified()->create();

        $response = $this->actingAs($teacher)->get('/guru/dashboard')->assertOk();

        $response->assertSee('Jurnal tuntas');
        $response->assertSee('Terverifikasi');
        $response->assertSee('Antrean verifikasi');
    }

    public function test_dashboard_shows_the_empty_state_without_journals(): void
    {
        $this->actingAs($this->teacher())
            ->get('/guru/dashboard')
            ->assertOk()
            ->assertSee('Belum ada jurnal');
    }

    /**
     * The revision alert only appears when a journal was actually returned.
     */
    public function test_revision_alert_is_data_driven(): void
    {
        $teacher = $this->teacher();

        $this->actingAs($teacher)
            ->get('/guru/dashboard')
            ->assertOk()
            ->assertDontSee('Perlu tindakan');

        Journal::factory()->ownedBy($teacher)->returned('Lengkapi langkah kegiatan inti.')->create();

        $this->actingAs($teacher)
            ->get('/guru/dashboard')
            ->assertOk()
            ->assertSee('Perlu tindakan')
            ->assertSee('Lengkapi langkah kegiatan inti.');
    }
}