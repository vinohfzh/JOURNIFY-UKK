<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * PHASE 2 — change the password of the signed-in account.
 *
 * Route mapping frame `Mbbu8`:
 *   GET /account/password  account.password.edit    Authenticated
 *        "Pengaturan akun"
 *   PUT /account/password  account.password.update  Authenticated
 *        "Re-auth dapat diwajibkan"
 *
 * The design flags this as a sensitive action ("Perubahan password adalah
 * tindakan sensitif dan dapat meminta autentikasi ulang"), which its frame
 * `NbGu7` presents as an informational notice rather than a second form. The
 * current-password field below is what actually enforces it: the update only
 * proceeds if the caller can produce the existing password, which is the
 * concrete form of "re-auth".
 *
 * NEEDS DECISION — whether an additional re-authentication window
 * (Laravel's `password.confirm` middleware / `password_timeout`) is required
 * is listed among the open TBDs. `password_timeout` is left at its framework
 * default and no confirm screen is wired, because the design does not show one.
 */
class PasswordController extends Controller
{
    public function edit(): View
    {
        return view('auth.change-password');
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
            // "Gunakan kebijakan password yang ditetapkan server."
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ], [
            'current_password.required' => 'Password saat ini wajib diisi.',
            'current_password.current_password' => 'Password saat ini tidak sesuai.',
            'password.required' => 'Password baru wajib diisi.',
            'password.confirmed' => 'Password tidak cocok. Periksa kembali konfirmasi password.',
        ]);

        $request->user()->forceFill([
            'password' => Hash::make($validated['password']),
        ])->save();

        // Rotate the session ID after a credential change so any session
        // established with the old password cannot continue to be used.
        $request->session()->regenerate();

        // The design only requires feedback that does not expose sensitive
        // data ("Feedback berhasil dan gagal ditampilkan tanpa mengungkap data
        // sensitif"), so this is a plain status flash.
        return back()->with('status', 'password-updated');
    }
}
