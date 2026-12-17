@php
    /*
     | PHASE 2 — Reset Password (redeem a reset token).
     |
     | Frames: `iGpnc` AUTH-RESET-D (1280x900)
     |         `e84u2u` AUTH-RESET-M (390x844)
     |
     | Desktop card `tJGAO`: 540 wide, gap 14, padding 30, radius 16.
     | Mobile card  `R2PI3I`: fill width, gap 11, padding 18.
     | Eyebrow "TOKEN PEMULIHAN" 12/900 desktop, 10/900 mobile.
     |
     | The desktop frame shows the mismatch state `aroA8` "Password Mismatch
     | Example" as a block above the submit button; the mobile frame shows the
     | same condition as inline text `htt84` "Password tidak cocok."
     */
@endphp

<x-auth.layout
    title="Atur password baru"
    icon="lock-keyhole"
    heading="Kembali masuk dengan aman"
    mobileContext="Atur password baru"
    body="Token reset divalidasi di server dan tidak pernah ditulis ke log aplikasi."
>
    <div class="flex flex-col gap-3.5 rounded-lg border border-border bg-surface p-5 lg:p-8">

        <div class="flex flex-col gap-1">
            <p class="text-10 font-extrabold tracking-wide text-primary uppercase lg:text-12">Token pemulihan</p>
            <h2 class="text-22 font-extrabold text-ink lg:text-28">Atur password baru</h2>
            <p class="text-12 font-medium text-muted lg:text-14">
                <span class="lg:hidden">Token sekali pakai · durasi TBD.</span>
                <span class="hidden lg:inline">Token aman, sekali pakai, dan memiliki masa berlaku (durasi TBD).</span>
            </p>
        </div>

        @if (session('status') === 'reset-failed')
            <x-auth.inline-error>
                Tautan pemulihan tidak berlaku atau sudah kedaluwarsa. Ajukan permintaan baru.
            </x-auth.inline-error>
        @endif

        {{-- "Valid Reset Token" — Alert info. Title and body both differ per
             breakpoint: desktop "Tautan pemulihan valid" / mobile "Tautan
             valid". --}}
        <x-alert variant="info">
            <x-slot:title>
                <span class="lg:hidden">Tautan valid</span>
                <span class="hidden lg:inline">Tautan pemulihan valid</span>
            </x-slot:title>
            <span class="lg:hidden">Buat password baru.</span>
            <span class="hidden lg:inline">Buat password baru untuk menyelesaikan pemulihan.</span>
        </x-alert>

        @php
            /*
             | State 8 — "Tampilkan validasi pada field konfirmasi." The
             | `confirmed` rule reports on `password`, so the mismatch is lifted
             | onto the confirmation control; a policy failure stays on the
             | password field.
             */
            $mismatch = collect($errors->get('password'))
                ->first(fn (string $message): bool => str_contains($message, 'cocok'));
        @endphp

        <form method="POST" action="{{ route('password.update') }}" class="flex flex-col gap-3.5" data-auth-form>
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            {{-- The broker locates the account by identifier, but the design's
                 reset card has no identifier field (its children are eyebrow,
                 title, subtitle, info alert, two password fields, mismatch
                 block, submit). The value travels from the link as a hidden
                 field so nothing unplanned is rendered. --}}
            <input type="hidden" name="identifier" value="{{ $identifier }}">

            {{-- "Reset New Password" l2POb --}}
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

            {{-- "Reset Confirmation" IfsfU --}}
            <x-auth.field label="Konfirmasi password" for="password_confirmation" :required="true">
                <x-auth.password-input
                    name="password_confirmation"
                    id="password_confirmation"
                    icon="lock"
                    placeholder="Ulangi password baru"
                    autocomplete="new-password"
                />
            </x-auth.field>

            {{-- "Password Mismatch Example" aroA8 / `htt84` — the design renders
                 this once, as a block after the confirmation field, only when
                 the confirmation does not match. --}}
            @if ($mismatch)
                <x-auth.inline-error>
                    <span class="lg:hidden">Password tidak cocok.</span>
                    <span class="hidden lg:inline">Password tidak cocok. Periksa kembali konfirmasi password.</span>
                </x-auth.inline-error>
            @endif

            {{-- "Reset Password Submit" j4Tj1 — Button primary, icon save --}}
            <x-button type="submit" variant="primary" class="w-full" data-submit>
                <span data-submit-icon class="flex" :data-icon-size="18">
                    <x-icon name="save" :size="18" />
                </span>
                <span data-submit-label data-pending="Menyimpan…">Perbarui password</span>
            </x-button>
        </form>
    </div>
</x-auth.layout>
