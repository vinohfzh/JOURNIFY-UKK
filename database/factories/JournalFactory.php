<?php

namespace Database\Factories;

use App\Enums\JournalStatus;
use App\Enums\LearningType;
use App\Models\Journal;
use App\Models\User;
use App\Support\JournalNumber;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Journal>
 */
class JournalFactory extends Factory
{
    /**
     * Sample values used only to fill test fixtures.
     *
     * These are deliberately NOT read from config('journal.*'): those lists hold
     * the school's real master data and are empty until it is handed over, so a
     * factory that read them could not create a record at all. They are test
     * fixtures, not school data, and never reach the application's option lists.
     */
    public const SAMPLE_CLASSES = ['VII A', 'VIII B', 'IX A', 'XI IPA 2'];

    public const SAMPLE_SUBJECTS = ['Matematika', 'Bahasa Indonesia', 'IPA'];

    public const SAMPLE_SESSIONS = ['Jam ke-1–2', 'Jam ke-3–4', 'Jam ke-5–6'];

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'number' => JournalNumber::format(fake()->unique()->numberBetween(1, 9999)),
            'taught_on' => fake()->dateTimeBetween('-3 months', 'now')->format('Y-m-d'),
            'class_name' => fake()->randomElement(self::SAMPLE_CLASSES),
            'subject' => fake()->randomElement(self::SAMPLE_SUBJECTS),
            'session' => fake()->randomElement(self::SAMPLE_SESSIONS),
            'material' => fake()->sentence(4),
            'objective' => fake()->sentence(8),
            'activity_summary' => fake()->paragraph(3),
            'students_present' => fake()->numberBetween(20, 36),
            'students_absent' => fake()->numberBetween(0, 4),
            'notes' => fake()->optional()->sentence(),
            'learning_type' => fake()->randomElement([LearningType::Teori, LearningType::Praktik]),
            'status' => JournalStatus::Draf,
        ];
    }

    /**
     * Assign the owning teacher.
     *
     * Named `ownedBy` rather than `for` because Factory::for() is a framework
     * method with a different signature.
     */
    public function ownedBy(User $teacher): static
    {
        return $this->state(fn () => ['user_id' => $teacher->getKey()]);
    }

    public function status(JournalStatus $status): static
    {
        return $this->state(fn () => [
            'status' => $status,
            // A submitted journal must carry a submission timestamp, matching
            // what the real transition writes.
            'submitted_at' => $status === JournalStatus::Draf ? null : now(),
        ]);
    }

    /**
     * A journal returned by Kurikulum, with the mandatory revision note the
     * design requires ("Alert wajib: catatan revisi Kurikulum + nama peninjau +
     * tanggal").
     */
    public function returned(string $note = 'Mohon lengkapi rincian langkah kegiatan inti.'): static
    {
        return $this->state(fn () => [
            'status' => JournalStatus::PerluRevisi,
            'submitted_at' => now()->subDays(3),
            'review_note' => $note,
            'reviewed_at' => now()->subDay(),
        ]);
    }

    public function verified(): static
    {
        return $this->state(fn () => [
            'status' => JournalStatus::Terverifikasi,
            'submitted_at' => now()->subDays(5),
            'verified_at' => now()->subDay(),
        ]);
    }
}