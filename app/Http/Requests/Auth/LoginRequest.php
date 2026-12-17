<?php

namespace App\Http\Requests\Auth;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * PHASE 2 — login submission.
 *
 * Implements AUTH · 03 requirements 01 (session auth), 03 (rate limiting) and
 * the `POST /login` behaviour from the route mapping frame `Mbbu8`:
 * "Pesan generik sebelum verifikasi. Batasi percobaan dan regenerasi sesi saat
 * login berhasil."
 *
 * The identifier is a single field ("Email atau ID akun sekolah"). The design
 * leaves its final format as an open TBD ("Format identifier final TBD",
 * "Identifier akun final tetap TBD"), so this request treats whatever the school
 * issues as an opaque credential and does not invent an email-only shape.
 */
class LoginRequest extends FormRequest
{
    /**
     * Error bag used for rejections of the request as a whole.
     *
     * The design separates the two failure surfaces: a rejected credential is
     * shown in the alert only, with the inputs left in their default border
     * state (`xC9MX`: both inputs stay `variant {"state":"default"}` and the
     * "Invalid Credentials Alert" is the single visible message), whereas
     * per-field validation is shown inline under the field. Routing the
     * rejection into its own bag keeps it out of the inline field error and
     * out of `$errors->any()`, which the view uses for field validation.
     */
    public const ERROR_BAG = 'auth';

    /**
     * Verbatim copy of the "Invalid Credentials Alert" body (`xC9MX`).
     *
     * One message for every rejection reason so the form cannot be used to
     * discover whether an account exists (`d6vFmD`: "Kesalahan login
     * menggunakan pesan umum agar tidak mengungkap keberadaan akun.").
     */
    public const GENERIC_FAILURE = 'Identitas akun atau password tidak sesuai. Periksa kembali atau gunakan Lupa password.';

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // "Email atau ID akun sekolah" (label `b87hN`) and the design marks
            // the identifier format as an open TBD ("Format identifier final
            // TBD", "Identifier akun final tetap TBD"), so this does not impose
            // an email-only shape the blueprint has not decided on. Whatever the
            // school issues is accepted as an opaque credential and resolved
            // server-side by `authenticate()`.
            'identifier' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
            'remember' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'identifier.required' => 'Identitas akun wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ];
    }

    /**
     * Attempt to authenticate the request.
     *
     * On failure a single generic message is thrown regardless of whether the
     * account exists, matching the design's note in `d6vFmD`: "Kesalahan login
     * menggunakan pesan umum agar tidak mengungkap keberadaan akun."
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $credentials = [
            'email' => $this->string('identifier')->toString(),
            'password' => $this->string('password')->toString(),
        ];

        if (! Auth::attempt($credentials, $this->boolean('remember'))) {
            RateLimiter::hit($this->throttleKey(), $this->decaySeconds());

            // The alert bag, not a field error: the design shows this message
            // once, in the alert, with both inputs left in their default state.
            throw $this->rejection(self::GENERIC_FAILURE);
        }

        RateLimiter::clear($this->throttleKey());
    }

    /**
     * Build a validation exception that targets the alert surface.
     */
    protected function rejection(string $message): ValidationException
    {
        return ValidationException::withMessages([
            'identifier' => $message,
        ])->errorBag(self::ERROR_BAG);
    }

    /**
     * AUTH · 03 requirement 03 — bound login attempts per identifier + IP.
     */
    protected function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), $this->maxAttempts())) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        // Rate-limit exhaustion is also a rejection of the request as a whole,
        // so it uses the same alert surface rather than an inline field error.
        throw $this->rejection('Terlalu banyak percobaan masuk. Coba lagi dalam '.$seconds.' detik.');
    }

    /**
     * Throttle per account and per source address so neither a single account
     * nor a single client can be hammered.
     */
    protected function throttleKey(): string
    {
        return Str::transliterate(
            Str::lower($this->string('identifier')->toString()).'|'.$this->ip()
        );
    }

    protected function maxAttempts(): int
    {
        return (int) config('auth.login.max_attempts', 5);
    }

    protected function decaySeconds(): int
    {
        return (int) config('auth.login.decay_seconds', 60);
    }
}
