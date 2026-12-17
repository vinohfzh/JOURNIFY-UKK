<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * PHASE 2 — login and logout.
 *
 * Route mapping frame `Mbbu8`:
 *   GET  /login   login           Guest         "Tampilkan form Login"
 *   POST /login   login.store     Guest         "Pesan generik sebelum
 *                                                verifikasi. Batasi percobaan
 *                                                dan regenerasi sesi saat
 *                                                login berhasil."
 *   POST /logout  logout          Authenticated "Invalidate session"
 *
 * Requirement 01 fixes the mechanism: "Gunakan mekanisme session Laravel;
 * bukan token auth di browser." Requirement 06 requires session regeneration
 * after a successful login; `$request->session()->regenerate()` provides it.
 */
class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        // Requirement 06 — new session ID immediately after login, which
        // also defeats session fixation.
        $request->session()->regenerate();

        // Redirect target comes from the stored role, never from the request
        // (`Mbbu8`: "Redirect pasca-login wajib berasal dari role server-side").
        $role = $request->user()->role;

        return redirect()->intended(
            $role ? route($role->dashboardRoute()) : route('login')
        );
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        // Requirement 07 — invalidate the server session and rotate the CSRF
        // token so neither the session nor a stale token can be replayed.
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
