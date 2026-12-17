<?php

namespace Tests\Feature\Guru;

use App\Enums\Role;
use App\Models\Journal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * PHASE 3 — server-side validation for the journal form and its attachments.
 *
 * Brief §5 asks for upload validation, size limits and MIME checks, and that no
 * user-supplied value is trusted. These tests attempt the forged payloads a
 * client could send.
 */
class JournalValidationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // These tests assert that a *configured* list rejects values outside it,
        // so the options are declared explicitly. The empty-configuration state is
        // covered separately in JournalReferenceDataTest.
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
            'objective' => 'Tujuan pembelajaran.',
            'activity_summary' => 'Ringkasan kegiatan.',
            'students_present' => 30,
            'students_absent' => 1,
            'action' => 'save',
        ], $overrides);
    }

    public function test_required_fields_are_enforced(): void
    {
        $this->actingAs($this->teacher())
            ->post('/guru/journals', ['action' => 'save'])
            ->assertSessionHasErrors([
                'taught_on', 'class_name', 'subject', 'session',
                'material', 'objective', 'activity_summary', 'students_present',
            ]);

        $this->assertSame(0, Journal::count());
    }

    /**
     * Kelas and Mata pelajaran come from a fixed option list; a value outside it
     * must be refused even though the UI would not offer it.
     */
    public function test_class_and_subject_must_come_from_the_allowed_options(): void
    {
        $this->actingAs($this->teacher())
            ->post('/guru/journals', $this->payload([
                'class_name' => 'Kelas Karangan',
                'subject' => 'Mapel Karangan',
            ]))
            ->assertSessionHasErrors(['class_name', 'subject']);
    }

    public function test_taught_on_cannot_be_in_the_future(): void
    {
        $this->actingAs($this->teacher())
            ->post('/guru/journals', $this->payload([
                'taught_on' => now()->addWeek()->format('Y-m-d'),
            ]))
            ->assertSessionHasErrors('taught_on');
    }

    public function test_attendance_must_be_numeric(): void
    {
        $this->actingAs($this->teacher())
            ->post('/guru/journals', $this->payload([
                'students_present' => 'banyak',
            ]))
            ->assertSessionHasErrors('students_present');
    }

    // ------------------------------------------------------------ attachments

    public function test_a_valid_image_is_stored_and_recorded(): void
    {
        Storage::fake('local');

        $this->actingAs($this->teacher())->post('/guru/journals', $this->payload([
            'attachments' => [UploadedFile::fake()->image('dokumentasi.jpg', 800, 600)],
        ]));

        $journal = Journal::firstOrFail();

        $this->assertCount(1, $journal->attachments);

        $attachment = $journal->attachments->first();

        $this->assertSame('dokumentasi.jpg', $attachment->original_name);
        $this->assertSame('local', $attachment->disk);
        $this->assertTrue(Storage::disk('local')->exists($attachment->path));

        // Files must not land in the public web root.
        $this->assertStringStartsWith('journals/', $attachment->path);
        Storage::disk('public')->assertMissing($attachment->path);
    }

    public function test_a_pdf_is_accepted(): void
    {
        Storage::fake('local');

        $this->actingAs($this->teacher())->post('/guru/journals', $this->payload([
            'attachments' => [UploadedFile::fake()->create('lkpd.pdf', 500, 'application/pdf')],
        ]))->assertSessionHasNoErrors();

        $this->assertCount(1, Journal::firstOrFail()->attachments);
    }

    public function test_a_disallowed_file_type_is_rejected(): void
    {
        Storage::fake('local');

        $this->actingAs($this->teacher())->post('/guru/journals', $this->payload([
            'attachments' => [UploadedFile::fake()->create('skrip.php', 10, 'text/x-php')],
        ]))->assertSessionHasErrors('attachments.0');

        $this->assertSame(0, Journal::count());
    }

    public function test_a_file_over_the_size_limit_is_rejected(): void
    {
        Storage::fake('local');

        $maxKb = (int) config('journal.attachments.max_kb');

        $this->actingAs($this->teacher())->post('/guru/journals', $this->payload([
            'attachments' => [UploadedFile::fake()->create('besar.jpg', $maxKb + 100, 'image/jpeg')],
        ]))->assertSessionHasErrors('attachments.0');

        $this->assertSame(0, Journal::count());
    }

    public function test_an_oversized_file_leaves_nothing_behind_on_the_disk(): void
    {
        Storage::fake('local');

        $maxKb = (int) config('journal.attachments.max_kb');

        $this->actingAs($this->teacher())->post('/guru/journals', $this->payload([
            'attachments' => [UploadedFile::fake()->create('besar.jpg', $maxKb + 100, 'image/jpeg')],
        ]));

        // The rejected request must not have written an orphan journal or file.
        $this->assertSame(0, Journal::count());
        $this->assertEmpty(Storage::disk('local')->allFiles());
    }

    public function test_too_many_attachments_are_rejected(): void
    {
        Storage::fake('local');

        $this->actingAs($this->teacher())->post('/guru/journals', $this->payload([
            'attachments' => collect(range(1, 6))
                ->map(fn (int $i) => UploadedFile::fake()->image("foto-{$i}.jpg"))
                ->all(),
        ]))->assertSessionHasErrors('attachments');
    }

    /**
     * `notes` mirrors the design's own validation message: an all-whitespace
     * value is not a valid note.
     */
    public function test_whitespace_only_notes_are_stripped_to_null(): void
    {
        $this->actingAs($this->teacher())->post('/guru/journals', $this->payload([
            'notes' => '   ',
        ]))->assertSessionHasNoErrors();

        $this->assertNull(Journal::firstOrFail()->notes);
    }
}