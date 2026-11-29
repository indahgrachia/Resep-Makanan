@php
    /**
     * Buat URL daftar resep dengan filter aktif + perubahan tertentu.
     * Contoh: $filterUrl(['kategori' => 'minuman'])  atau  $filterUrl(['waktu' => null]) untuk menghapus.
     * array_filter() membuang nilai kosong agar URL tetap bersih.
     */
    $filterUrl = fn (array $changes = []): string => route('recipes.index', array_filter([...$filters, ...$changes]));

    $activeCategory = $categories->firstWhere('slug', $filters['kategori']);
    $hasFilters = filled($filters['q']) || filled($filters['kategori']) || filled($filters['waktu']);

    $heading = match (true) {
        filled($filters['q']) => 'Hasil untuk “'.$filters['q'].'”',
        $activeCategory !== null => $activeCategory->name,
        default => 'Jelajah Resep',
    };

    $chipBase = 'inline-flex shrink-0 items-center gap-1.5 rounded-pill border px-4 py-2 text-sm font-medium transition';
    $chipIdle = 'border-terakota-200 bg-white hover:border-terakota hover:text-terakota dark:border-zinc-700 dark:bg-zinc-800 dark:hover:border-terakota-400 dark:hover:text-terakota-400';
    $chipActive = 'border-terakota bg-terakota text-white shadow-card dark:border-terakota-500 dark:bg-terakota-500';
@endphp

<x-layouts::app :title="$heading">
    {{-- ========================= JUDUL ========================= --}}
    <header class="mb-6">
        <p class="text-sm font-semibold uppercase tracking-widest text-terakota dark:text-terakota-400">
            {{ $activeCategory ? $activeCategory->icon.' Kategori' : 'Koleksi resep' }}
        </p>
        <h1 class="mt-1 text-3xl font-semibold sm:text-4xl">{{ $heading }}</h1>
        <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ $recipes->total() }} resep ditemukan</p>
    </header>

    {{-- ========================= FILTER ========================= --}}
    <section aria-label="Pencarian dan filter" class="surface mb-8 space-y-5 p-4 shadow-card sm:p-6">
        {{-- Live search: Enter → hasil lengkap, filter lain (kategori/waktu/urut) ikut dibawa --}}
        <livewire:recipe-search
            :initial="$filters['q']"
            :carry="['kategori' => $filters['kategori'], 'waktu' => $filters['waktu'], 'urut' => $filters['urut']]"
            size="md"
        />

        {{-- Cadangan bila JavaScript mati: form GET biasa --}}
        <noscript>
            <form action="{{ route('recipes.index') }}" method="GET" class="mt-2 flex gap-2">
                <input type="search" name="q" value="{{ $filters['q'] }}" class="flex-1 rounded-pill border px-4 py-2" aria-label="Cari resep">
                <button type="submit" class="rounded-pill bg-terakota px-4 text-white">Cari</button>
            </form>
        </noscript>

        {{-- Kategori --}}
        <div>
            <h2 class="mb-2 text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Kategori</h2>
            <nav aria-label="Filter kategori" class="-mx-1 flex gap-2 overflow-x-auto px-1 pb-1">
                <a href="{{ $filterUrl(['kategori' => null]) }}" @class([$chipBase, $activeCategory === null ? $chipActive : $chipIdle]) @if ($activeCategory === null) aria-current="true" @endif>
                    Semua
                </a>
                @foreach ($categories as $category)
                    @php $isActive = $filters['kategori'] === $category->slug; @endphp
                    <a
                        href="{{ $filterUrl(['kategori' => $isActive ? null : $category->slug]) }}"
                        @class([$chipBase, $isActive ? $chipActive : $chipIdle])
                        @if ($isActive) aria-current="true" @endif
                    >
                        <span aria-hidden="true">{{ $category->icon }}</span>
                        {{ $category->name }}
                        <span class="text-xs opacity-70">{{ $category->recipes_count }}</span>
                    </a>
                @endforeach
            </nav>
        </div>

        <div class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
            {{-- Waktu masak --}}
            <div>
                <h2 class="mb-2 text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Waktu masak</h2>
                <nav aria-label="Filter waktu masak" class="-mx-1 flex gap-2 overflow-x-auto px-1 pb-1">
                    @foreach ($cookingTimes as $value => $label)
                        @php $isActive = $filters['waktu'] === (string) $value; @endphp
                        <a
                            href="{{ $filterUrl(['waktu' => $isActive ? null : (string) $value]) }}"
                            @class([$chipBase, $isActive ? $chipActive : $chipIdle])
                            @if ($isActive) aria-current="true" @endif
                        >
                            <flux:icon.clock variant="micro" />
                            {{ $label }}
                        </a>
                    @endforeach
                </nav>
            </div>

            {{-- Urutan --}}
            <div>
                <h2 class="mb-2 text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Urutkan</h2>
                <nav aria-label="Urutkan resep" class="inline-flex rounded-pill bg-krem p-1 dark:bg-zinc-900">
                    @foreach ($sortOptions as $value => $label)
                        @php $isActive = ($filters['urut'] ?? 'terbaru') === $value; @endphp
                        <a
                            href="{{ $filterUrl(['urut' => $value === 'terbaru' ? null : $value]) }}"
                            @class([
                                'rounded-pill px-4 py-1.5 text-sm font-medium transition',
                                'bg-white text-terakota shadow-card dark:bg-zinc-800 dark:text-terakota-400' => $isActive,
                                'text-zinc-600 hover:text-terakota dark:text-zinc-400' => ! $isActive,
                            ])
                            @if ($isActive) aria-current="true" @endif
                        >
                            {{ $label }}
                        </a>
                    @endforeach
                </nav>
            </div>
        </div>

        @if ($hasFilters)
            <div class="flex flex-wrap items-center gap-2 border-t border-zinc-100 pt-4 text-sm dark:border-zinc-700">
                <span class="text-zinc-500 dark:text-zinc-400">Filter aktif:</span>
                @if (filled($filters['q']))
                    <a href="{{ $filterUrl(['q' => null]) }}" class="inline-flex items-center gap-1 rounded-pill bg-terakota-100 px-3 py-1 text-terakota-800 hover:bg-terakota-200 dark:bg-terakota-900/40 dark:text-terakota-200">
                        “{{ $filters['q'] }}” <flux:icon.x-mark variant="micro" /><span class="sr-only">hapus</span>
                    </a>
                @endif
                @if ($activeCategory)
                    <a href="{{ $filterUrl(['kategori' => null]) }}" class="inline-flex items-center gap-1 rounded-pill bg-terakota-100 px-3 py-1 text-terakota-800 hover:bg-terakota-200 dark:bg-terakota-900/40 dark:text-terakota-200">
                        {{ $activeCategory->name }} <flux:icon.x-mark variant="micro" /><span class="sr-only">hapus</span>
                    </a>
                @endif
                @if (filled($filters['waktu']))
                    <a href="{{ $filterUrl(['waktu' => null]) }}" class="inline-flex items-center gap-1 rounded-pill bg-terakota-100 px-3 py-1 text-terakota-800 hover:bg-terakota-200 dark:bg-terakota-900/40 dark:text-terakota-200">
                        {{ $cookingTimes[$filters['waktu']] }} <flux:icon.x-mark variant="micro" /><span class="sr-only">hapus</span>
                    </a>
                @endif
                <a href="{{ route('recipes.index') }}" class="ms-auto font-medium text-terakota hover:underline dark:text-terakota-400">Hapus semua</a>
            </div>
        @endif
    </section>

    {{-- ========================= HASIL ========================= --}}
    @if ($recipes->isEmpty())
        <div class="surface flex flex-col items-center gap-3 px-6 py-16 text-center shadow-card">
            <span class="text-5xl" aria-hidden="true">🥄</span>
            <h2 class="text-xl font-semibold">Resepnya belum ketemu</h2>
            <p class="max-w-sm text-sm text-zinc-600 dark:text-zinc-400">
                Coba kata kunci lain, misalnya nama bahan seperti “bawang” atau “santan”, atau hapus beberapa filter.
            </p>
            <flux:button :href="route('recipes.index')" variant="primary" class="mt-2">Lihat semua resep</flux:button>
        </div>
    @else
        <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($recipes as $recipe)
                <x-recipe-card :recipe="$recipe" class="animate-fade-up" />
            @endforeach
        </div>

        <div class="mt-10">
            {{ $recipes->links('partials.pagination') }}
        </div>
    @endif
</x-layouts::app>
