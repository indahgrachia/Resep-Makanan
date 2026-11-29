<x-layouts::app :title="'Ubah: '.$recipe->title">
    <div class="mx-auto max-w-3xl">
        <header class="mb-8 flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm font-semibold uppercase tracking-widest text-terakota dark:text-terakota-400">Ubah resep</p>
                <h1 class="mt-1 text-3xl font-semibold sm:text-4xl">{{ $recipe->title }}</h1>
            </div>
            <flux:button :href="route('recipes.show', $recipe)" variant="ghost" icon="arrow-left">Batal</flux:button>
        </header>

        @include('recipes.partials.form', [
            'action' => route('recipes.update', $recipe),
            'method' => 'PUT',
        ])
    </div>
</x-layouts::app>
