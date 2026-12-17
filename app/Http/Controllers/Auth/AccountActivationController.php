<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AccountActivationToken;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * PHASE 2 — account activation.
 *
 * Route mapping frame `Mbbu8`:
 *   GET  /account/activate/{token}  activation.show   Guest
 *        "Validasi hash token, expiry, dan status unused"
 *   POST /account/activate          activation.store  Guest
 *        "Set password; konsumsi token secara atomik"
 *
 * Requirement 04 applies in full: tokens are cryptographically random, only a
 * hash is stored, they carry an expiry, are single-use, and become invalid the
 * moment they are consumed.
 *
 * Requirement 12 is honoured by having no self-registration endpoint: a user
 * row can only be reached through an invitation token.
 *
 * NEEDS DECISION — how an invitation is actually issued to a person (channel
 * and who may create the account) is an explicit open TBD in the design
 * ("Kanal pengiriman dan pembuat akun: TBD"). This controller deliberately
 * does not invent one. `AccountActivationToken::issueFor()` is the seam a
 * future invitation feature will call, and no mail is sent from here.
 */
class AccountActivationController extends Controller
{
    public function show(Request $request, string $token): View|RedirectResponse
    {
        $activation = AccountActivationToken::findUsable($token);

        // An expired, used or unknown token never renders the form. The design
        // is explicit: "Jangan tampilkan form aktif. Arahkan ke pihak sekolah
        // untuk undangan baru."
        if (! $activation) {
            return redirect()->route('login')->with('status', 'invalid-invitation');
        }

        return view('auth.activate', [
            'token' => $token,
            'account' => $activation->user,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            // The design sets no policy of its own and defers to the server:
            // "Gunakan kebijakan password yang ditetapkan server." Laravel's
            // default rule is used rather than invented numbers.
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ], [
            'password.required' => 'Password baru wajib diisi.',
            'password.confirmed' => 'Password tidak cocok. Periksa kembali konfirmasi password.',
        ]);

        $raw = $validated['token'];
        $plain = $validated['password'];

        // Consume the token atomically: the row is locked, re-checked, and
        // marked used inside one transaction so a token cannot be redeemed
        // twice by concurrent requests ("konsumsi token secara atomik").
        $consumed = DB::transaction(function () use ($raw, $plain) {
            $activation = AccountActivationToken::query()
                ->where('token_hash', AccountActivationToken::hash($raw))
                ->whereNull('used_at')
                ->where('expires_at', '>', now())
                ->lockForUpdate()
                ->first();

            if (! $activation) {
                return false;
            }

            $activation->user->forceFill([
                'password' => Hash::make($plain),
            ])->save();

            $activation->forceFill(['used_at' => now()])->save();

            return true;
        });

        if (! $consumed) {
            return redirect()->route('login')->with('status', 'invalid-invitation');
        }

        // "Setelah berhasil, pengguna diarahkan ke halaman Login."
        return redirect()->route('login')->with('status', 'account-activated');
    }
}
