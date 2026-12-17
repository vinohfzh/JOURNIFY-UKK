@php
    /*
     | PHASE 2 — Aktivasi Akun (account activation via invitation token).
     |
     | Frames: `A5fdQl` AUTH-ACTIVATE-D (1280x900)
     |         `HUusX`  AUTH-ACTIVATE-M (390x844)
     |
     | Desktop card `tS1W0`: 540 wide, gap 14, padding 30, radius 16.
     | Mobile card  `dRP0C`: fill width, gap 11, padding 18.
     | Eyebrow "UNDANGAN RESMI" 12/900 desktop, 10/900 mobile.
     | Title 28px/900 desktop, 22px/900 mobile.
     |
     | Reached from `activation.show`, which only renders this view for an
     | unused, unexpired token; anything else redirects to login.
     */
@endphp

<x-auth.layout
    title="Aktivasi akun"
    icon="badge-check"
    heading="Satu undangan, satu akun"
    mobileContext="Aktifkan akun"
    body="Token diverifikasi sebelum password dapat dibuat. Akun aktif mengikuti aturan sekolah."
>
    <div class="flex flex-col gap-3.5 rounded-lg border border-border bg-surface p-5 lg:p-8">
        @php
            /*
             | State 8 — "Nilai konfirmasi berbeda dari password baru." →
             | "Tampilkan validasi pada field konfirmasi." The `confirmed` rule
             | reports on `password`, so the mismatch is lifted onto the
             | confirmation control and every other `password` error stays on
             | the password field.
             */
            $mismatch = collect($errors->get('password'))
                ->first(fn (string $message): bool => str_contains($message, 'cocok'));
        @endphp


        <div class="flex flex-col gap-1">
            <p class="text-10 font-extrabold tracking-wide text-primary uppercase lg:text-12">Undangan resmi</p>
            <h2 class="text-22 font-extrabold text-ink lg:text-28">Aktifkan akun JOURNIFY</h2>
            <p class="text-12 font-medium text-muted lg:text-14">
                <span class="lg:hidden">Buat password pertama kali.</span>
                <span class="hidden lg:inline">Buat password pertama kali. Tidak ada pilihan role.</span>
            </p>
        </div>

        {{-- No rejection alert on this screen. State 2/3 (invitation expired
             or already used) never render the form at all — the controller
             redirects to Login — and State 8 sends a password mismatch to the
             confirmation field. The only alert the frame defines is the
             "Valid Invitation Notice" below. --}}

        {{-- "Valid Invitation Notice" Oh0SN / `sLJoS` — Alert info,
             title "Undangan valid". The body copy differs per breakpoint:
             desktop "Identitas akun dan role berasal dari data sekolah.",
             mobile  "Akun dan role ditetapkan sekolah." --}}
        <x-alert variant="info" title="Undangan valid">
            <span class="lg:hidden">Akun dan role ditetapkan sekolah.</span>
            <span class="hidden lg:inline">Identitas akun dan role berasal dari data sekolah.</span>
        </x-alert>

        {{-- "Assigned Account Summary" u2XCE — desktop only; the mobile frame
             has no equivalent block. surface-2, radius 12, padding 12, gap 5. --}}
        @if (isset($account))
            <div class="hidden flex-col gap-1.5 rounded-md bg-surface-2 p-3 lg:flex">
                <p class="text-10 font-extrabold text-muted uppercase">Akun yang diundang</p>
                <p class="text-13 font-extrabold text-ink">{{ $account->email }}</p>
                <p class="text-12 font-semibold text-muted">
                    Role ditetapkan sekolah · Tidak dapat diubah
                </p>
            </div>
        @endif

        <form method="POST" action="{{ route('activation.store') }}" class="flex flex-col gap-3.5" data-auth-form>
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            {{-- "Activation Password" macx6 — label 13/800, helper 11/500 --}}
            <x-auth.field
                label="Buat password"
                for="password"
                :required="true"
                helper="Gunakan kebijakan password yang ditetapkan server."
                :error="$mismatch ? null : $errors->first('password')"
            >
                <x-auth.password-input
                    name="password"
                    id="password"
                    icon="lock"
                    placeholder="Masukkan password baru"
                    autocomplete="new-password"
                    :invalid="$errors->has('password') && ! $mismatch"
                />
            </x-auth.field>

            {{-- "Activation Confirmation" FC0Gg — State 8 puts the mismatch on
                 this control, not on the password field above. --}}
            <x-auth.field
                label="Konfirmasi password"
                for="password_confirmation"
                :required="true"
                :error="$mismatch"
            >
                <x-auth.password-input
                    name="password_confirmation"
                    id="password_confirmation"
                    icon="lock"
                    placeholder="Ulangi password baru"
                    autocomplete="new-password"
                    :invalid="(bool) $mismatch"
                />
            </x-auth.field>

            {{-- "Activate Account Submit" RYAmh — Button primary, icon shield-check --}}
            <x-button type="submit" variant="primary" class="w-full" data-submit>
                <span data-submit-icon class="flex" :data-icon-size="18">
                    <x-icon name="shield-check" :size="18" />
                </span>
                <span data-submit-label data-pending="Mengaktifkan…">Aktifkan akun</span>
            </x-button>

            {{-- "Activation Redirect Note" HObWS — 11px/500 muted --}}
            <p class="text-11 font-medium text-muted">
                <span class="lg:hidden">Berhasil → kembali ke Login.</span>
                <span class="hidden lg:inline">Setelah berhasil, pengguna diarahkan ke halaman Login.</span>
            </p>
        </form>
    </div>
</x-auth.layout>
