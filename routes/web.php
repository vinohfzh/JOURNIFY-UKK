<?php

use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| JOURNIFY routes
|--------------------------------------------------------------------------
| Route names and paths follow the route mapping documented in
| design/journify.pen (frame `Mbbu8`). Only the routes needed by the screens
| implemented so far are registered; authentication routes arrive in PHASE 2
| and the remaining Kurikulum / Tata Usaha routes in PHASES 4-5.
|
| Nothing here implements business logic. Screens render static presentation
| data until the relevant phase defines behaviour from the design.
*/

Route::redirect('/', '/guru/dashboard')->name('home');

// Foundation verification surface for the shared components (see PHASE 1).
Route::view('/design-system', 'design-system')->name('design-system');

Route::prefix('guru')->name('guru.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'guru'])->name('dashboard');
});

Route::prefix('kurikulum')->name('kurikulum.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'kurikulum'])->name('dashboard');
});

Route::prefix('tu')->name('tu.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'tu'])->name('dashboard');
});
