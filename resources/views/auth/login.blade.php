@php
    /*
     | PHASE 2 — Login.
     |
     | Frames: `d6vFmD` AUTH-LOGIN-D · Login Desktop (1280x900)
     |         `cHzn4` AUTH-LOGIN-M · Login Mobile (390x844)
     | Alternate state: `xC9MX` / `oKsfD` "Kredensial tidak valid" (jVmTh).
     |
     | Desktop card `D1IRQl`: 520 wide, gap 16, padding 32, radius 16 (r-lg).
     | Mobile card  `r2CzRy`: fill width, gap 16, padding 20, radius 16.
     | Title 30px/900 desktop, 25px/900 mobile; subtitle 14px/500 muted,
     | 13px/500 mobile.
     */
@endphp

<x-auth.layout
    title="Masuk"
    icon="shield"
    heading="Akses sekolah yang terverifikasi"
    body="Akun JOURNIFY dibuat melalui undangan resmi dan digunakan sesuai role yang ditetapkan sekolah."
>
    <div class="flex flex-col gap-4 rounded-lg border border-border bg-surface p-5 lg:p-8">

        <div class="flex flex-col gap-1">
            {{-- "Login Eyebrow" s1VCp — 12px/900 primary, uppercase copy. --}}
            <p class="text-12 font-extrabold tracking-wide text-primary uppercase">Akses akun sekolah</p>

            {{-- "Login Title" kZaEA 30/900 desktop · "Mobile Login Title" AJVpE 25/900 --}}
            <h2 class="text-25 font-extrabold text-ink lg:text-30">Masuk ke JOURNIFY</h2>

            {{-- "Login Subtitle" kz0ru 14/500 · "Mobile Login Subtitle" hL8fB 13/500 --}}
            <p class="text-13 font-medium text-muted lg:text-14">
                <span class="lg:hidden">Gunakan akun resmi dari sekolah.</span>
                <span class="hidden lg:inline">Gunakan identitas akun yang diberikan sekolah.</span>
            </p>
        </div>

        {{-- "Invalid Credentials Alert" — tone error, the single surface for a
             rejected request. The design keeps both inputs in their default
             border state here, so the message never also appears inline under
             the identifier. Copy is verbatim from `xC9MX`. --}}
        @if ($authError = $errors->getBag(\App\Http\Requests\Auth\LoginRequest::ERROR_BAG)->first())
            <x-alert variant="error" title="Tidak dapat masuk">
                {{ $authError }}
            </x-alert>
        @endif

        @if (session('status') === 'account-activated')
            <x-alert variant="info" title="Akun aktif">
                Password tersimpan. Silakan masuk menggunakan akun sekolah Anda.
            </x-alert>
        @elseif (session('status') === 'password-reset')
            <x-alert variant="info" title="Password diperbarui">
                Silakan masuk menggunakan password baru Anda.
            </x-alert>
        @elseif (session('status') === 'invalid-invitation')
            <x-alert variant="warning" title="Undangan tidak berlaku">
                Tautan undangan sudah kedaluwarsa atau telah digunakan. Hubungi pihak sekolah untuk undangan baru.
            </x-alert>
        @endif

        <form method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-4" data-auth-form>
            @csrf

            {{-- "Login Identifier" b87hN — column gap 7, label row gap 4. Only
                 field-level validation lands here; a rejected request is shown
                 in the alert above, matching `xC9MX` where this input stays in
                 its default state. --}}
            <x-auth.field
                label="Email atau ID akun sekolah"
                for="identifier"
                :required="true"
                :error="$errors->first('identifier')"
            >
                <x-input
                    name="identifier"
                    id="identifier"
                    type="email"
                    icon="user-round"
                    placeholder="nama@sekolah.sch.id"
                    autocomplete="username"
                    autofocus
                    :value="old('identifier')"
                    :invalid="$errors->has('identifier')"
                    :aria-describedby="$errors->has('identifier') ? 'identifier-error' : null"
                />
            </x-auth.field>

            {{-- "Login Password" R5G2e --}}
            <x-auth.field label="Password" for="password" :required="true">
                <x-auth.password-input
                    name="password"
                    id="password"
                    icon="lock-keyhole"
                    placeholder="Masukkan password"
                    autocomplete="current-password"
                />
            </x-auth.field>

            {{-- "Login Options" I4veQY — space_between on desktop; the mobile
                 frame stacks the checkbox above the link (`tK65N`, `HfMBu`). --}}
            <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                {{-- "Remember Me Proposed" enTlv — the design marks this
                     "Proposed" and lists Remember Me policy as an open TBD, so
                     the control is rendered as the frames show it and its
                     behaviour is the framework default. --}}
                <x-checkbox
                    name="remember"
                    id="remember"
                    label="Ingat saya"
                    :checked="old('remember')"
                />

                <a href="{{ route('password.request') }}" class="text-13 font-extrabold text-primary hover:text-primary-ink">
                    Lupa password?
                </a>
            </div>

            {{-- "Login Submit" CRRLd — Button primary, icon log-in, label "Masuk" --}}
            <x-button type="submit" variant="primary" class="w-full" data-submit>
                <span data-submit-icon class="flex" :data-icon-size="18">
                    <x-icon name="log-in" :size="18" />
                </span>
                <span data-submit-label>Masuk</span>
            </x-button>

            {{-- "Invite Only Notice" WVmre — surface-2 panel, radius 12, padding 14 --}}
            <div class="flex gap-2.5 rounded-md bg-surface-2 p-3.5">
                <x-icon name="building-2" :size="18" class="mt-px shrink-0 text-primary" />
                <p class="text-13 font-semibold text-ink-2">
                    Belum memiliki akun? Hubungi pihak sekolah untuk mendapatkan akses JOURNIFY.
                </p>
            </div>

            {{-- "Login Security Note" wdEk9 — 12px/500 subtle --}}
            <p class="text-12 font-medium text-subtle">
                Kesalahan login menggunakan pesan umum agar tidak mengungkap keberadaan akun.
            </p>
        </form>
    </div>
</x-auth.layout>
