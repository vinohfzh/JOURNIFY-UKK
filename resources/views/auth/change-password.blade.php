@php
    /*
     | PHASE 2 — Ganti Password (change the password of the active account).
     |
     | Frames: `NbGu7` AUTH-CHANGE-D (1280x900)
     |         `y1meB` AUTH-CHANGE-M (390x844)
     |
     | Desktop card `rKsNE`: 540 wide, gap 14, padding 30, radius 16.
     | Mobile card  `gGtU6`: fill width, gap 11, padding 18.
     | Eyebrow "KEAMANAN AKUN" 12/900 desktop, 10/900 mobile.
     |
     | Desktop has three fields (current, new, confirm) and the mobile frame
     | has the same three (`tQ9Ve`, `J9kkdY`, `Zn0uj`), so the layouts match and
     | only the type scale changes.
     */
@endphp

<x-auth.layout
    title="Ganti password"
    icon="rotate-key"
    heading="Jaga keamanan akun"
    mobileContext="Ganti password"
    body="Session dan otorisasi role tetap divalidasi server sebelum perubahan disimpan."
>
    <div class="flex flex-col gap-3.5 rounded-lg border border-border bg-surface p-5 lg:p-8">
        @php
            /*
             | State 8 — "Nilai konfirmasi berbeda dari password baru." →
             | "Tampilkan validasi pada field konfirmasi." The `confirmed` rule
             | reports on `password`, so the mismatch is lifted onto the
             | confirmation control; every other `password` error (the server
             | policy) stays on the password field.
             */
            $mismatch = collect($errors->get('password'))
                ->first(fn (string $message): bool => str_contains($message, 'cocok'));
        @endphp


        <div class="flex flex-col gap-1">
            <p class="text-10 font-extrabold tracking-wide text-primary uppercase lg:text-12">Keamanan akun</p>
            <h2 class="text-22 font-extrabold text-ink lg:text-28">Ganti password</h2>
            <p class="text-12 font-medium text-muted lg:text-14">
                <span class="lg:hidden">Perbarui kredensial akun.</span>
                <span class="hidden lg:inline">Perbarui kredensial akun yang sedang aktif.</span>
            </p>
        </div>

        {{-- "Sensitive Action Notice" j8KHU / `ZDjKh` — Alert info. The title
             and body both differ per breakpoint in the design, so both are
             slotted rather than passed as props. --}}
        <x-alert variant="info">
            <x-slot:title>
                <span class="lg:hidden">Tindakan sensitif</span>
                <span class="hidden lg:inline">Autentikasi ulang diperlukan</span>
            </x-slot:title>
            <span class="lg:hidden">Autentikasi ulang dapat diminta.</span>
            <span class="hidden lg:inline">Perubahan password adalah tindakan sensitif dan dapat meminta login ulang sesuai kebijakan keamanan.</span>
        </x-alert>

        <form method="POST" action="{{ route('account.password.update') }}" class="flex flex-col gap-3.5" data-auth-form>
            @csrf
            @method('PUT')

            {{-- "Current Password" ig3XP --}}
            <x-auth.field
                label="Password saat ini"
                for="current_password"
                :required="true"
                :error="$errors->first('current_password')"
            >
                <x-auth.password-input
                    name="current_password"
                    id="current_password"
                    icon="lock"
                    placeholder="Masukkan password saat ini"
                    autocomplete="current-password"
                    :invalid="$errors->has('current_password')"
                />
            </x-auth.field>

            {{-- "New Account Password" KcFGE --}}
            <x-auth.field
                label="Password baru"
                for="password"
                :required="true"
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

            {{-- "Confirm Account Password" x0HrF — State 8 puts the mismatch
                 here, matching the reset frame's treatment. --}}
            <x-auth.field
                label="Konfirmasi password baru"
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

            {{-- "Password Updated Confirmation" — tone success, positioned
                 after the fields and before the submit button, exactly as the
                 "Ganti Password · Berhasil" state frame shows it. Copy is
                 verbatim from that frame: "Password berhasil diubah" /
                 "Password baru tersimpan." --}}
            @if (session('status') === 'password-updated')
                <x-alert variant="success" title="Password berhasil diubah">
                    Password baru tersimpan.
                </x-alert>
            @endif

            {{-- "Change Password Submit" i6xhe0 — Button primary, icon save --}}
            <x-button type="submit" variant="primary" class="w-full" data-submit>
                <span data-submit-icon class="flex" :data-icon-size="18">
                    <x-icon name="save" :size="18" />
                </span>
                <span data-submit-label data-pending="Menyimpan…">Simpan password</span>
            </x-button>

            {{-- "Change Password Feedback" BYJqD — 11px/500 muted --}}
            <p class="text-11 font-medium text-muted">
                Feedback berhasil dan gagal ditampilkan tanpa mengungkap data sensitif.
            </p>
        </form>
    </div>
</x-auth.layout>
