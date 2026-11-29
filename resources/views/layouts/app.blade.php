@props([
    'title' => null,
    // true = konten selebar layar (untuk hero beranda). false = dibungkus container.
    'bleed' => false,
])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="flex min-h-screen flex-col bg-krem font-sans text-arang antialiased dark:bg-zinc-900 dark:text-zinc-100">
        <a href="#konten" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2">
            Langsung ke konten
        </a>

        {{-- ============================ HEADER ============================ --}}
        <flux:header container sticky class="z-40 border-b border-terakota-100/80 bg-krem/90 backdrop-blur dark:border-zinc-800 dark:bg-zinc-900/90">
            <flux:sidebar.toggle class="mr-2 lg:hidden" icon="bars-2" inset="left" aria-label="Buka menu" />

            <x-app-logo class="me-6" />

            <flux:navbar class="-mb-px max-lg:hidden">
                <flux:navbar.item icon="home" :href="route('home')" :current="request()->routeIs('home')">
                    Beranda
                </flux:navbar.item>
                <flux:navbar.item icon="book-open" :href="route('recipes.index')" :current="request()->routeIs('recipes.index')">
                    Jelajah Resep
                </flux:navbar.item>
                @auth
                    <flux:navbar.item icon="heart" :href="route('favorites.index')" :current="request()->routeIs('favorites.*')">
                        Favorit Saya
                    </flux:navbar.item>
                @endauth
                @can('admin')
                    <flux:navbar.item icon="shield-check" :href="route('admin.categories.index')" :current="request()->routeIs('admin.*')">
                        Admin
                    </flux:navbar.item>
                @endcan
            </flux:navbar>

            <flux:spacer />

            <div class="flex items-center gap-1.5">
                <flux:button
                    :href="route('recipes.index')"
                    icon="magnifying-glass"
                    variant="ghost"
                    class="lg:hidden"
                    aria-label="Cari resep"
                />

                {{-- Tombol mode gelap/terang (fitur Appearance dari Flux) --}}
                <flux:button
                    x-data
                    x-on:click="$flux.dark = ! $flux.dark"
                    variant="ghost"
                    aria-label="Ganti mode gelap/terang"
                >
                    <flux:icon.moon variant="mini" class="dark:hidden" />
                    <flux:icon.sun variant="mini" class="hidden dark:block" />
                </flux:button>

                @auth
                    <flux:button :href="route('recipes.create')" icon="plus" variant="primary" class="max-sm:hidden">
                        Tulis Resep
                    </flux:button>
                    <x-desktop-user-menu />
                @else
                    <flux:button :href="route('login')" variant="ghost">Masuk</flux:button>
                    <flux:button :href="route('register')" variant="primary" class="max-sm:hidden">Daftar</flux:button>
                @endauth
            </div>
        </flux:header>

        {{-- ======================= MENU MOBILE (laci) ======================= --}}
        <flux:sidebar collapsible="mobile" sticky class="border-e border-terakota-100 bg-krem lg:hidden dark:border-zinc-800 dark:bg-zinc-900">
            <flux:sidebar.header>
                <x-app-logo />
                <flux:sidebar.collapse />
            </flux:sidebar.header>

            <flux:sidebar.nav>
                <flux:sidebar.item icon="home" :href="route('home')" :current="request()->routeIs('home')">Beranda</flux:sidebar.item>
                <flux:sidebar.item icon="book-open" :href="route('recipes.index')" :current="request()->routeIs('recipes.index')">Jelajah Resep</flux:sidebar.item>
                @auth
                    <flux:sidebar.item icon="plus" :href="route('recipes.create')" :current="request()->routeIs('recipes.create')">Tulis Resep</flux:sidebar.item>
                    <flux:sidebar.item icon="squares-2x2" :href="route('dashboard')" :current="request()->routeIs('dashboard')">Resep Saya</flux:sidebar.item>
                    <flux:sidebar.item icon="heart" :href="route('favorites.index')" :current="request()->routeIs('favorites.*')">Favorit Saya</flux:sidebar.item>
                @endauth
                @can('admin')
                    <flux:sidebar.item icon="shield-check" :href="route('admin.categories.index')" :current="request()->routeIs('admin.*')">Panel Admin</flux:sidebar.item>
                @endcan
            </flux:sidebar.nav>

            <flux:spacer />

            @guest
                <flux:sidebar.nav>
                    <flux:sidebar.item icon="arrow-right-end-on-rectangle" :href="route('login')">Masuk</flux:sidebar.item>
                    <flux:sidebar.item icon="user-plus" :href="route('register')">Daftar</flux:sidebar.item>
                </flux:sidebar.nav>
            @endguest
        </flux:sidebar>

        {{-- ============================ KONTEN ============================ --}}
        <main id="konten" class="flex-1">
            @if ($bleed)
                {{ $slot }}
            @else
                <div class="mx-auto w-full max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
                    {{ $slot }}
                </div>
            @endif
        </main>

        {{-- ============================ FOOTER ============================ --}}
        <footer class="mt-12 border-t border-terakota-100 bg-white/60 dark:border-zinc-800 dark:bg-zinc-950/40">
            <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-4 px-4 py-8 text-sm text-zinc-600 sm:flex-row sm:px-6 lg:px-8 dark:text-zinc-400">
                <x-app-logo />
                <p>Dimasak dengan ❤️ untuk dapur Indonesia · {{ now()->year }}</p>
            </div>
        </footer>

        <x-toast />

        @fluxScripts
    </body>
</html>
