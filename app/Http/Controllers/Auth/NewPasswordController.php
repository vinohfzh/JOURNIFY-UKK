<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

/**
 * PHASE 2 — redeem a password reset token.
 *
 * Route mapping frame `Mbbu8`:
 *   GET  /reset-password/{token}  password.reset   Guest
 *        "Validasi hash token reset, expiry, unused"
 *   POST /reset-password          password.update  Guest
 *        "Simpan password; invalidasi token"
 *
 * Requirement 04 (single-use, hashed, expiring tokens) is satisfied by
 * Laravel's password broker, which stores only a hash, enforces `expire`, and
 * deletes the token row on success — i.e. invalidated immediately after use.
 */
class NewPasswordController extends Controller
{
    public function create(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'identifier' => $request->string('email')->toString(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required', 'string'],
            // Presence only — the identifier format is an open TBD.
            'identifier' => ['required', 'string', 'max:255'],
            // "Gunakan kebijakan password yang ditetapkan server."
            'password' => ['required', 'string', 'confirmed', PasswordRule::defaults()],
        ], [
            'identifier.required' => 'Identitas akun wajib diisi.',
            'password.required' => 'Password baru wajib diisi.',
            'password.confirmed' => 'Password tidak cocok. Periksa kembali konfirmasi password.',
        ]);

        $status = Password::reset(
            [
                'email' => $request->string('identifier')->toString(),
                'password' => $request->string('password')->toString(),
                'password_confirmation' => $request->string('password_confirmation')->toString(),
                'token' => $request->string('token')->toString(),
            ],
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        if ($status !== Password::PasswordReset) {
            // Token invalid/expired, or the identifier does not match. The
            // design's copy is generic here too: "Respons selalu generik."
            return back()->withInput($request->only('identifier'))
                ->with('status', 'reset-failed');
        }

        return redirect()->route('login')->with('status', 'password-reset');
    }
}
