<x-layouts::app title="Favorit Saya">
    <header class="mb-8">
        <p class="text-sm font-semibold uppercase tracking-widest text-cabai">❤️ Disimpan</p>
        <h1 class="mt-1 text-3xl font-semibold sm:text-4xl">Favorit Saya</h1>
        <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">
            {{ $recipes->total() }} resep yang ingin kamu masak lagi.
        </p>
    </header>

    @if ($recipes->isEmpty())
        <div class="surface flex flex-col items-center gap-3 px-6 py-16 text-center shadow-card">
            <span class="text-5xl" aria-hidden="true">💛</span>
            <h2 class="text-xl font-semibold">Belum ada resep favorit</h2>
            <p class="max-w-sm text-sm text-zinc-600 dark:text-zinc-400">
                Klik ikon hati di kartu resep mana pun untuk menyimpannya di sini.
            </p>
            <flux:button :href="route('recipes.index')" variant="primary" class="mt-2">Jelajah resep</flux:button>
        </div>
    @else
        <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($recipes as $recipe)
                {{--
                    Saat hati di kartu ini diklik "tidak favorit", event "favorite-toggled"
                    dari tombol akan naik (bubble) ke div ini → kartu memudar & menghilang.
                --}}
                <div
                    x-data="{ removed: false }"
                    x-on:favorite-toggled="removed = ! $event.detail.favorited"
                    x-show="! removed"
                    x-transition:leave="transition duration-300 ease-in"
                    x-transition:leave-start="opacity-100 scale-100"
                    x-transition:leave-end="opacity-0 scale-95"
                >
                    <x-recipe-card :recipe="$recipe" class="h-full" />
                </div>
            @endforeach
        </div>

        <div class="mt-10">
            {{ $recipes->links('partials.pagination') }}
        </div>
    @endif
</x-layouts::app>
