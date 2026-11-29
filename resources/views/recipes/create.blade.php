<x-layouts::app title="Tulis Resep">
    <div class="mx-auto max-w-3xl">
        <header class="mb-8">
            <p class="text-sm font-semibold uppercase tracking-widest text-terakota dark:text-terakota-400">Resep baru</p>
            <h1 class="mt-1 text-3xl font-semibold sm:text-4xl">Bagikan resep andalanmu</h1>
            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">Empat langkah singkat: info, bahan, cara memasak, lalu cek pratinjau.</p>
        </header>

        @include('recipes.partials.form', [
            'action' => route('recipes.store'),
            'method' => 'POST',
        ])
    </div>
</x-layouts::app>
