<x-layouts::app title="Resep Saya">
    <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-3xl font-semibold">Resep Saya</h1>
            <p class="text-sm text-zinc-600 dark:text-zinc-400">
                Halo, {{ auth()->user()->name }}! Ini semua resep yang sudah kamu bagikan.
            </p>
        </div>
        <flux:button :href="route('recipes.create')" icon="plus" variant="primary">Tulis Resep</flux:button>
    </div>

    @if ($recipes->isEmpty())
        <div class="surface flex flex-col items-center gap-3 px-6 py-16 text-center shadow-card">
            <span class="text-5xl" aria-hidden="true">🍳</span>
            <h2 class="text-xl font-semibold">Dapurmu masih kosong</h2>
            <p class="max-w-sm text-sm text-zinc-600 dark:text-zinc-400">Bagikan resep andalan keluargamu, biar makin banyak yang bisa mencoba.</p>
            <flux:button :href="route('recipes.create')" variant="primary" class="mt-2">Tulis resep pertama</flux:button>
        </div>
    @else
        <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($recipes as $recipe)
                <x-recipe-card :recipe="$recipe" />
            @endforeach
        </div>

        <div class="mt-8">
            {{ $recipes->links('partials.pagination') }}
        </div>
    @endif
</x-layouts::app>
