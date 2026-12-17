@props([
    'role' => 'guru',
    'activeNav' => 1,
    'title' => 'JOURNIFY',
])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} · JOURNIFY</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=nunito:400,500,600,700,800" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-bg font-sans text-ink antialiased">
    {{--
     | The shell is a two-column flex box that fills the viewport. On mobile the
     | bottom navigation is a normal flow item at the end of the column (not a
     | `fixed` overlay), so it can never cover the last row of page content while
     | scrolling. `sticky` keeps it pinned within the visible viewport as the
     | page scrolls.
     --}}
    <div class="flex min-h-screen">
        {{-- Desktop navigation --}}
        <x-sidebar :role="$role" :active="$activeNav" />

        <div class="flex min-w-0 flex-1 flex-col">
            {{-- Mobile navigation --}}
            <x-mobile-topbar :role="$role" />

            {{-- Desktop topbar --}}
            <x-topbar :role="$role" />

            <main class="flex-1">
                <div class="flex w-full flex-col gap-6 p-4 lg:p-6">
                    {{ $slot }}
                </div>
            </main>

            <x-bottom-nav :role="$role" :active="$activeNav" class="sticky bottom-0" />
        </div>
    </div>
</body>
</html>
