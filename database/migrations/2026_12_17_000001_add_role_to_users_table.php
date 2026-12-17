<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * PHASE 2 (authentication) — role storage.
 *
 * The design (`journify.pen`, AUTH · 03 · Security Requirements Handoff,
 * requirement 08) states: "Role berasal dari data sekolah dan otorisasi
 * diperiksa server-side pada setiap resource. Form pengguna tidak menerima
 * pilihan role." A role therefore has to be persisted server-side; it is
 * never supplied by the login form.
 *
 * The three role values mirror the role prefixes already established in
 * PHASE 1 (routes/web.php): guru, kurikulum, tu.
 *
 * No default is applied on purpose: role is assigned by the school, so every
 * insert must state it explicitly rather than inherit a permissive fallback.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->after('password')->index();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('role');
        });
    }
};
