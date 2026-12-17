@php
    /*
     | PHASE 2 — `/forbidden` (route name `errors.403`).
     |
     | The route mapping frame `Mbbu8` declares it for "Akses role tidak sesuai":
     |   "Tampilkan 403 dan arahkan ke area sesuai role."
     |
     | The design does not provide a drawn 403 screen, so no new visual
     | vocabulary is invented here. The page reuses only components and tokens
     | already defined in the design system: the auth shell for framing and the
     | existing Button/Alert components.
     */
@endphp

<x-auth.layout
    title="Akses ditolak"
    icon="triangle-alert"
    heading="Akses role tidak sesuai"
    mobileContext="Akses ditolak"
    body="Halaman ini tidak tersedia untuk role akun Anda saat ini."
>
    <div class="flex flex-col gap-4 rounded-lg border border-border bg-surface p-5 lg:p-8">
        <div class="flex flex-col gap-1">
            <p class="text-10 font-extrabold tracking-wide text-primary uppercase lg:text-12">403 · Akses ditolak</p>
            <h2 class="text-22 font-extrabold text-ink lg:text-28">403 · Akses ditolak</h2>
            <p class="text-12 font-medium text-muted lg:text-14">
                Anda tidak memiliki izin untuk membuka halaman ini. Kembali ke area sesuai role akun Anda.
            </p>
        </div>

        <a href="{{ auth()->check() && auth()->user()->role ? route(auth()->user()->role->dashboardRoute()) : route('login') }}"
           class="inline-flex h-11 w-full items-center justify-center gap-2 rounded-btn bg-primary px-5 text-14 font-bold text-white transition-colors hover:bg-primary-ink">
            <x-icon name="layout-dashboard" :size="18" />
            Kembali ke Dashboard
        </a>

        @auth
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="inline-flex h-11 w-full items-center justify-center gap-2 rounded-btn border border-border bg-surface px-5 text-14 font-bold text-ink transition-colors hover:bg-surface-2">
                    <x-icon name="log-out" :size="18" />
                    Keluar
                </button>
            </form>
        @endauth
    </div>
</x-auth.layout>
