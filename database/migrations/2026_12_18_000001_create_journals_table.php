<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * PHASE 3 — Guru journal records.
 *
 * Columns follow the fields the design actually draws in frames `Ftvlb` /
 * `Q19Gy` (Tanggal mengajar, Kelas, Mata pelajaran, Jam ke-/sesi, Materi pokok,
 * Tujuan pembelajaran, Ringkasan kegiatan, Siswa hadir, Tidak hadir, Catatan
 * tambahan, Lampiran). The brief also names "Tugas" and "Materi selanjutnya";
 * those do not exist in the design and were confirmed out of scope, so they are
 * deliberately absent.
 *
 * `status` stores the raw enum value. A string column (rather than a database
 * enum) keeps the migration portable across the sqlite test driver and MySQL,
 * and the cast in App\Models\Journal keeps the domain closed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('journals', function (Blueprint $table) {
            $table->id();

            // Every journal belongs to exactly one teacher. Cascade on delete so
            // an account removal cannot strand orphan rows.
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // Reference number shown in the design (JR-0149 / JR-0115).
            $table->string('number', 20)->unique();

            $table->date('taught_on');
            $table->string('class_name', 50);
            $table->string('subject', 100);
            $table->string('session', 50);

            $table->text('material');
            $table->text('objective');
            $table->text('activity_summary');

            $table->unsignedSmallInteger('students_present')->default(0);
            $table->unsignedSmallInteger('students_absent')->default(0);

            $table->text('notes')->nullable();

            $table->string('status', 30)->default('draf');
            $table->timestamp('submitted_at')->nullable();

            // Populated only by the Kurikulum review flow (PHASE 4). Present now
            // because the Guru side must render the revision note and reviewer
            // the design shows in `iG0H2` and `Ftvlb`.
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('review_note')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('verified_at')->nullable();

            $table->timestamps();

            // Riwayat filters by status, class and period; the dashboard sorts by
            // date. Covering the owner + date pair keeps both cheap.
            $table->index(['user_id', 'taught_on']);
            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('journals');
    }
};