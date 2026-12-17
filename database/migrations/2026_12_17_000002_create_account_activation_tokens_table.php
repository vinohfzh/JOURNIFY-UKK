<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * PHASE 2 (authentication) — account activation tokens.
 *
 * Required by the route mapping frame `Mbbu8`:
 *   GET  /account/activate/{token}  activation.show
 *     "Validasi hash token, expiry, dan status unused"
 *   POST /account/activate          activation.store
 *     "Set password; konsumsi token secara atomik"
 *
 * Required by AUTH · 03 · Security Requirements Handoff, requirement 04:
 * "Token aktivasi/reset dibuat random secara kriptografis, hanya hash yang
 * disimpan, memiliki expiry, single-use, dan langsung invalid setelah
 * digunakan."
 *
 * `token_hash` stores a hash only — the raw token never touches the database
 * (requirement 11, secret-safe logging, applies to storage too).
 * `expires_at` is driven by config('auth.activation.expire'); the exact
 * duration is an open TBD in the design, so it is configurable rather than
 * hard-coded.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('account_activation_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('token_hash')->unique();
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'used_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_activation_tokens');
    }
};
