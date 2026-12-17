<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * PHASE 3 — jenis pembelajaran (teori / praktik).
 *
 * A separate migration rather than an edit to
 * 2026_12_18_000001_create_journals_table: that migration has already run
 * (batch 3), and editing an applied migration would leave existing databases
 * without the column while fresh installs had it.
 *
 * The default is `teori` for rows created before this column existed. It is a
 * data default only — new entries always send an explicit value (the Form
 * Request requires it), so this never silently decides the kind of a session a
 * teacher is recording.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('journals', 'learning_type')) {
            return;
        }

        Schema::table('journals', function (Blueprint $table) {
            // Same reasoning as `status`: a portable string column closed by the
            // enum cast on the model, not a database ENUM.
            $table->string('learning_type', 20)->default('teori')->after('subject');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('journals', 'learning_type')) {
            return;
        }

        Schema::table('journals', function (Blueprint $table) {
            $table->dropColumn('learning_type');
        });
    }
};