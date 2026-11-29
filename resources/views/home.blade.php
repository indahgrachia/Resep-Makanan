{{-- Beranda: hero + live search, chip kategori, resep populer & terbaru. --}}
<x-layouts::app :bleed="true">
    {{-- ============================ HERO ============================ --}}
    <section class="relative overflow-hidden bg-gradient-to-b from-terakota-100 to-krem dark:from-zinc-800 dark:to-zinc-900">
        <div class="mx-auto max-w-4xl px-4 pb-14 pt-12 text-center sm:px-6 sm:pt-20">
            <p class="text-sm font-semibold uppercase tracking-widest text-terakota dark:text-terakota-400">Dapur Hangat</p>
            <h1 class="mt-3 text-4xl font-semibold leading-tight sm:text-5xl">
                Mau masak apa <span class="italic text-terakota dark:text-terakota-400">hari ini?</span>
            </h1>
            <p class="mx-auto mt-4 max-w-xl text-zinc-600 dark:text-zinc-300">
                Temukan resep rumahan dari judul atau bahan yang ada di kulkasmu.
            </p>

            {{-- Live search (Livewire): hasil muncul saat mengetik --}}
            <div class="mx-auto mt-8 max-w-2xl">
                <livewire:recipe-search />
            </div>

            <nav aria-label="Kategori" class="mt-8 flex flex-wrap justify-center gap-2">
                @foreach ($categories as $category)
                    <a
                        href="{{ route('recipes.index', ['kategori' => $category->slug]) }}"
                        class="inline-flex items-center gap-1.5 rounded-pill border border-terakota-200 bg-white px-4 py-2 text-sm font-medium transition hover:-translate-y-0.5 hover:border-terakota hover:text-terakota dark:border-zinc-700 dark:bg-zinc-800 dark:hover:border-terakota-400 dark:hover:text-terakota-400"
                    >
                        <span aria-hidden="true">{{ $category->icon }}</span>
                        {{ $category->name }}
                    </a>
                @endforeach
            </nav>
        </div>
    </section>

    <div class="mx-auto max-w-7xl space-y-14 px-4 py-12 sm:px-6 lg:px-8">
        {{-- ========================= POPULER ========================= --}}
        <section aria-labelledby="judul-populer">
            <div class="mb-6 flex items-end justify-between gap-4">
                <div>
                    <h2 id="judul-populer" class="text-2xl font-semibold sm:text-3xl">Paling disukai</h2>
                    <p class="text-sm text-zinc-600 dark:text-zinc-400">Rating tertinggi dari para juru masak rumahan.</p>
                </div>
                <flux:link :href="route('recipes.index', ['urut' => 'rating'])" class="shrink-0 text-sm">Lihat semua →</flux:link>
            </div>

            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @forelse ($popularRecipes as $recipe)
                    <x-recipe-card :recipe="$recipe" />
                @empty
                    <p class="text-zinc-500">Belum ada resep.</p>
                @endforelse
            </div>
        </section>

        {{-- ========================= TERBARU ========================= --}}
        <section aria-labelledby="judul-terbaru">
            <div class="mb-6 flex items-end justify-between gap-4">
                <div>
                    <h2 id="judul-terbaru" class="text-2xl font-semibold sm:text-3xl">Baru keluar dari dapur</h2>
                    <p class="text-sm text-zinc-600 dark:text-zinc-400">Resep terbaru yang dibagikan komunitas.</p>
                </div>
                <flux:link :href="route('recipes.index')" class="shrink-0 text-sm">Lihat semua →</flux:link>
            </div>

            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($latestRecipes as $recipe)
                    <x-recipe-card :recipe="$recipe" />
                @endforeach
            </div>
        </section>
    </div>
</x-layouts::app>
