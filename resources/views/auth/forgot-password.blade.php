@php
    /*
     | PHASE 2 — Lupa Password (request reset instructions).
     |
     | Frames: `x7D9kX` AUTH-FORGOT-D (1280x900)
     |         `Mquu5`  AUTH-FORGOT-M (390x844)
     |
     | Desktop card `J8NueR`: 540 wide, gap 14, padding 30, radius 16.
     | Mobile card  `iJITa`: fill width, gap 11, padding 18.
     | Eyebrow "PEMULIHAN AKUN" 12/900 desktop, 10/900 mobile.
     |
     | Two alternate states appear in the desktop frame:
     |   `P8agbJ` "Generic Forgot Response" — Alert info, "Respons privasi",
     |            "Jika data cocok, instruksi pemulihan akan dikirim melalui
     |            kanal resmi sekolah."
     |   `iEUkl`  "Forgot Error Retry" — inline red block:
     |            "Permintaan belum dapat diproses. Coba lagi beberapa saat."
     | The mobile frame carries the same two states inline (`S73Pg`, `wv1U3`).
     */
@endphp

<x-auth.layout
    title="Lupa password"
    icon="key-round"
    heading="Pulihkan akses dengan aman"
    mobileContext="Lupa password?"
    body="Permintaan selalu menerima respons generik. Rate limiting dan audit keamanan diterapkan di server."
>
    <div class="flex flex-col gap-3.5 rounded-lg border border-border bg-surface p-5 lg:p-8">

        <div class="flex flex-col gap-1">
            <p class="text-10 font-extrabold tracking-wide text-primary uppercase lg:text-12">Pemulihan akun</p>
            <h2 class="text-22 font-extrabold text-ink lg:text-28">Lupa password?</h2>
            <p class="text-12 font-medium text-muted lg:text-14">
                <span class="lg:hidden">Masukkan identitas akun.</span>
                <span class="hidden lg:inline">Masukkan identitas akun. Respons tidak mengungkap keberadaan akun.</span>
            </p>
        </div>

        @if (session('status') === 'reset-link-requested')
            {{-- "Generic Forgot Response" — the same copy whether or not the
                 account exists, which is the security property the design asks
                 for: "Permintaan selalu menerima respons generik." --}}
            <x-alert variant="info" title="Respons privasi">
                Jika data cocok, instruksi pemulihan akan dikirim melalui kanal resmi sekolah.
            </x-alert>
        @endif

        @if ($errors->any() && ! $errors->has('identifier'))
            {{-- "Forgot Error Retry" iEUkl — the frame's inline block, for a
                 request that could not be processed. A problem with the field
                 itself is a field error and renders inline under the control,
                 not here. The mobile variant `wv1U3` uses shorter copy. --}}
            <x-auth.inline-error>
                <span class="lg:hidden">Gagal diproses? Coba lagi beberapa saat.</span>
                <span class="hidden lg:inline">Permintaan belum dapat diproses. Coba lagi beberapa saat.</span>
            </x-auth.inline-error>
        @endif

        <form method="POST" action="{{ route('password.email') }}" class="flex flex-col gap-3.5" data-auth-form>
            @csrf

            {{-- "Forgot Identifier" uTtOg — icon `user` per frame I4yrH --}}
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
                    icon="user"
                    placeholder="nama@sekolah.sch.id"
                    autocomplete="username"
                    :value="old('identifier')"
                    :invalid="$errors->has('identifier')"
                />
            </x-auth.field>

            {{-- "Forgot Submit" R2IMA — Button primary, icon send, "Kirim instruksi".
                 The submitting variant `zypab` shows "Mengirim…". --}}
            <x-button type="submit" variant="primary" class="w-full" data-submit>
                <span data-submit-icon class="flex" :data-icon-size="18">
                    <x-icon name="send" :size="18" />
                </span>
                <span data-submit-label data-pending="Mengirim…">Kirim instruksi</span>
            </x-button>

            <a href="{{ route('login') }}" class="flex items-center justify-center gap-2 text-13 font-extrabold text-primary hover:text-primary-ink">
                <x-icon name="arrow-left" :size="16" />
                Kembali ke Login
            </a>
        </form>
    </div>
</x-auth.layout>
