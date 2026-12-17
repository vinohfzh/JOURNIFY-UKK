<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * PHASE 3 — journal attachments (Lampiran dokumentasi).
 *
 * The design allows one or more files per journal ("Lampiran dokumentasi" with
 * an uploaded and an empty state). Each row records the stored file plus the
 * original name and size so the UI can show "1,4 MB · Diunggah 5 Des 2026"
 * without touching the filesystem.
 *
 * Files live on the private disk; only metadata is stored here. The `path`
 * column is relative to the disk root so the storage location can move.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('journal_attachments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('journal_id')->constrained()->cascadeOnDelete();

            $table->string('disk', 30)->default('local');
            $table->string('path');
            $table->string('original_name');
            $table->string('mime_type', 100);
            $table->unsignedInteger('size'); // bytes

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('journal_attachments');
    }
};