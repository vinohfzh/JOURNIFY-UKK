<?php

use App\Http\Controllers\Auth\AccountActivationController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Guru\DashboardController as GuruDashboardController;
use App\Http\Controllers\Guru\JournalController as GuruJournalController;
use App\Http\Controllers\Guru\JournalIndexController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| JOURNIFY routes
|--------------------------------------------------------------------------
| Route names and paths follow the route mapping documented in
| design/journify.pen (frame `Mbbu8`, "Authentication Route Mapping"). Every
| path, route name and access level in the PHASE 2 block below is taken from
| that table rather than chosen freely.
|
| Nothing here implements business logic. Screens render static presentation
| data until the relevant phase defines behaviour from the design.
*/

Route::redirect('/', '/guru/dashboard')->name('home');

// Foundation verification surface for the shared components (see PHASE 1).
Route::view('/design-system', 'design-system')->name('design-system');

/*
|--------------------------------------------------------------------------
| PHASE 2 — Authentication
|--------------------------------------------------------------------------
| Marker for the exact set of routes in `Mbbu8`. Guests are routed through
| the `guest` middleware so an authenticated user cannot open a login form,
| and state-changing verbs are covered by the web group's CSRF protection
| (AUTH · 03 requirement 05).
*/
Route::middleware('guest')->group(function () {
    // GET /login · login · Guest · "Tampilkan form Login"
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');

    // POST /login · login.store · Guest · "Pesan generik sebelum verifikasi.
    // Batasi percobaan dan regenerasi sesi saat login berhasil."
    //
    // Throttling is owned by LoginRequest rather than a route-level
    // `throttle:` middleware. Attaching both would increment the same limiter
    // key twice per attempt (halving the effective allowance) and would surface
    // a bare 429 instead of the "Tidak dapat masuk" alert the design shows for
    // a rejected login (`xC9MX` / `oKsfD`).
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->name('login.store');

    // GET /account/activate/{token} · activation.show · Guest
    // "Validasi hash token, expiry, dan status unused"
    Route::get('/account/activate/{token}', [AccountActivationController::class, 'show'])
        ->name('activation.show');

    // POST /account/activate · activation.store · Guest
    // "Set password; konsumsi token secara atomik"
    Route::post('/account/activate', [AccountActivationController::class, 'store'])
        ->name('activation.store');

    // GET /forgot-password · password.request · Guest
    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])
        ->name('password.request');

    // POST /forgot-password · password.email · Guest · "Respons generik; rate limit"
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])
        ->middleware('throttle:password-email')
        ->name('password.email');

    // GET /reset-password/{token} · password.reset · Guest
    // "Validasi hash token reset, expiry, unused"
    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])
        ->name('password.reset');

    // POST /reset-password · password.update · Guest · "Simpan password; invalidasi token"
    Route::post('/reset-password', [NewPasswordController::class, 'store'])
        ->name('password.update');
});

Route::middleware('auth')->group(function () {
    // POST /logout · logout · Authenticated · "Invalidate session"
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    // GET /account/password · account.password.edit · Authenticated
    Route::get('/account/password', [PasswordController::class, 'edit'])
        ->name('account.password.edit');

    // PUT /account/password · account.password.update · Authenticated
    // "Re-auth dapat diwajibkan"
    Route::put('/account/password', [PasswordController::class, 'update'])
        ->name('account.password.update');

    // GET /forbidden · errors.403 · Authenticated · "Akses role tidak sesuai"
    Route::view('/forbidden', 'errors.403')->name('errors.403');
});

/*
|--------------------------------------------------------------------------
| PHASE 3 — Guru module
|--------------------------------------------------------------------------
| The Guru area is the first module built on the PHASE 1 shell and the PHASE 2
| authentication. It is now protected by `auth` + `role:guru`, and per-record
| ownership is enforced by App\Policies\JournalPolicy on top of that.
|
| Route names match the PHASE 1 navigation (guru.dashboard,
| guru.journals.create, guru.journals.index), so the existing sidebar and bottom
| nav light up without further change.
*/
Route::middleware(['auth', 'role:guru'])
    ->prefix('guru')
    ->name('guru.')
    ->group(function () {
        // Dasbor Guru — frames ftW0c / W0bn1m
        Route::get('/dashboard', GuruDashboardController::class)->name('dashboard');

        // Riwayat Jurnal — frames iG0H2 / Rzqvq
        Route::get('/journals', JournalIndexController::class)->name('journals.index');

        // Buat Jurnal — frames Ftvlb / Q19Gy (create / draft / revision modes)
        Route::get('/journals/create', [GuruJournalController::class, 'create'])->name('journals.create');
        Route::post('/journals', [GuruJournalController::class, 'store'])->name('journals.store');

        Route::get('/journals/{journal}', [GuruJournalController::class, 'show'])->name('journals.show');
        Route::get('/journals/{journal}/edit', [GuruJournalController::class, 'edit'])->name('journals.edit');
        Route::put('/journals/{journal}', [GuruJournalController::class, 'update'])->name('journals.update');
    });

/*
|--------------------------------------------------------------------------
| PHASE 1 — role dashboards (Kurikulum & Tata Usaha)
|--------------------------------------------------------------------------
| Still open on purpose: they are placeholder shells owned by PHASES 4-5, and
| the PHASE 1 test suite asserts they render without an authenticated session.
| Adding `auth`/`role` here belongs to those phases.
*/
Route::prefix('kurikulum')->name('kurikulum.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'kurikulum'])->name('dashboard');
});

Route::prefix('tu')->name('tu.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'tu'])->name('dashboard');
});
