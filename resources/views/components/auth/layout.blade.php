@props([
    'title',
    'heading' => null,
    'body' => null,
    'icon' => 'shield',
    'mobileContext' => null,
    'policy' => 'INVITE-ONLY · Role ditetapkan oleh sekolah · Tanpa pendaftaran publik',
])

@php
    /*
     | PHASE 2 — authentication shell.
     |
     | Frame contract, taken from the ten auth frames in design/journify.pen
     | (`EnIgW` / `P2Raz` / `yoXfh` / `poNgd` / `ugC6G` desktop brand panel and
     | `WqNw3` / `pWXvq` / `m4fmUl` / `egQcg` / `bfxEE` mobile brand header):
     |
     |   desktop  brand panel 460 wide, gradient -135 (135deg), padding 48,
     |            gap 20/16, space_between: brand, promise, lifecycle
     |   desktop  content area 820 wide, padding 56/48, centred card 520/540
     |   mobile   brand header 148/142 tall, gradient -135, padding 20/18
     |   mobile   form area padding 16, card padding 20/18
     |
     | The two arrangements are one markup tree: the panel is a sidebar above
     | `lg`, and collapses into the compact gradient header below it. This
     | matches how PHASE 1's `layouts/app.blade.php` already switches shells.
     */
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} · JOURNIFY</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    {{-- Nunito 800/900 are used by every heading in the auth frames. --}}
    <link href="https://fonts.bunny.net/css?family=nunito:400,500,600,700,800,900" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/js/auth.js'])
</head>
<body class="min-h-screen bg-bg font-sans text-ink antialiased">
    <div class="flex min-h-screen flex-col lg:flex-row">

        {{-- ============================ Brand panel ============================ --}}
        <aside class="journify-auth-gradient flex shrink-0 flex-col gap-5 p-5 lg:min-h-screen lg:w-[460px] lg:justify-between lg:gap-5 lg:p-12">

            {{-- Brand --}}
            <div class="flex items-center gap-2.5">
                <span class="flex h-9 w-9 items-center justify-center rounded-[10px] bg-white">
                    <x-icon name="book-open-check" :size="22" class="text-primary" />
                </span>
                <span class="text-20 font-extrabold text-white">JOURNIFY</span>
            </div>

            {{-- Promise / message. The mobile frames place a compact context row
                 here — icon plus a short title (`wJCZd` "Aktifkan akun",
                 `Ebw9h` "Lupa password?", `wes1M` "Atur password baru",
                 `lVDWe` "Ganti password"). The login mobile header `WqNw3`
                 carries no context row and no promise block at all, so both
                 are conditional. --}}
            <div class="flex flex-col gap-3.5">
                @if ($mobileContext)
                    <div class="flex items-center gap-2.5 lg:hidden">
                        <x-icon :name="$icon" :size="24" class="shrink-0 text-white" />
                        <h1 class="text-18 font-extrabold text-white">{{ $mobileContext }}</h1>
                    </div>
                @endif

                <span class="hidden h-[72px] w-[72px] items-center justify-center rounded-3xl bg-white/15 lg:flex">
                    <x-icon :name="$icon" :size="38" class="text-white" />
                </span>

                @if ($heading)
                    {{-- `ynZNj` desktop promise title is 38px. The promise block
                         exists only in the desktop brand panel; every mobile
                         auth header (`WqNw3`, `pWXvq`, `m4fmUl`, `egQcg`,
                         `bfxEE`) holds just the brand plus an optional context
                         row, so this is desktop-only. --}}
                    <h1 class="hidden text-38 font-extrabold text-white lg:block">{{ $heading }}</h1>
                @endif

                @if ($body)
                    <p class="hidden text-18 font-semibold text-[#E2E8FF] lg:block">{{ $body }}</p>
                @endif
            </div>

            {{-- Desktop-only lifecycle list. The invitation sequence is fixed by
                 the design and is not a step tracker tied to real state. --}}
            <div class="hidden flex-col gap-2.5 lg:flex">
                @foreach ([
                    'Undangan resmi',
                    'Aktivasi akun',
                    'Masuk sesuai role',
                ] as $index => $step)
                    <div class="flex items-center gap-2.5">
                        <span class="flex h-7 w-7 items-center justify-center rounded-full bg-white/15 text-12 font-extrabold text-white">
                            {{ $index + 1 }}
                        </span>
                        <span class="text-14 font-bold text-white">{{ $step }}</span>
                    </div>
                @endforeach
            </div>

            {{-- The policy line is desktop-only: it does not appear in any mobile
                 auth frame (it belongs to the 460-wide brand panel, not the
                 148-tall mobile header). --}}
            @if ($policy)
                <p class="hidden text-13 font-extrabold text-white lg:block">{{ $policy }}</p>
            @endif
        </aside>

        {{-- ============================ Content area ============================ --}}
        <main class="flex flex-1 items-center justify-center p-4 lg:p-12">
            <div class="w-full max-w-[540px]">
                {{ $slot }}
            </div>
        </main>
    </div>
</body>
</html>
