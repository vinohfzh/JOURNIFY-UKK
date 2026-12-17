<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

/**
 * PHASE 2 — request a password reset.
 *
 * Route mapping frame `Mbbu8`:
 *   GET  /forgot-password  password.request  Guest  "Form permintaan pemulihan"
 *   POST /forgot-password  password.email    Guest  "Respons generik; rate limit"
 *
 * Requirement 03 asks for rate limiting on reset requests, which Laravel's
 * password broker applies through its `throttle` setting (config/auth.php).
 *
 * NEEDS DECISION — the delivery channel for reset instructions is an open TBD
 * in the design ("Kanal pengiriman dan pembuat akun: TBD"). Laravel's broker
 * sends the notification through the mailer; MAIL_MAILER is currently `log`,
 * so nothing leaves the machine. No channel is invented here.
 */
class PasswordResetLinkController extends Controller
{
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    public function store(Request $request): RedirectResponse
    {
        // Presence only: the design leaves the identifier format open
        // ("Format identifier final TBD"), so no email-only rule is imposed.
        $request->validate([
            'identifier' => ['required', 'string', 'max:255'],
        ], [
            'identifier.required' => 'Identitas akun wajib diisi.',
        ]);

        Password::sendResetLink([
            'email' => $request->string('identifier')->toString(),
        ]);

        // The broker's result is intentionally ignored. The design requires a
        // generic response so the endpoint cannot be used to discover whether
        // an account exists: "Permintaan selalu menerima respons generik."
        return back()->with('status', 'reset-link-requested');
    }
}
