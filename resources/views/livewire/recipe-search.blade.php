{{--
    View komponen Livewire App\Livewire\RecipeSearch.
    - wire:model.live.debounce.300ms : kirim ketikan ke server 300 ms setelah berhenti mengetik
    - Alpine (x-data) hanya mengatur buka/tutup dropdown & navigasi keyboard
--}}
@php
    $isLarge = $size === 'lg';
@endphp

<div
    x-data="{ open: false, active: -1 }"
    x-on:click.outside="open = false"
    x-on:keydown.escape.window="open = false"
    class="relative w-full"
>
    <form wire:submit="submit" role="search" @class([
        'flex items-center gap-2 bg-white dark:bg-zinc-800',
        'rounded-pill p-2 shadow-card-hover' => $isLarge,
        'rounded-pill border border-zinc-200 p-1 dark:border-zinc-700' => ! $isLarge,
    ])>
        <label for="live-search-{{ $size }}" class="sr-only">Cari resep berdasarkan judul atau bahan</label>
        <flux:icon.magnifying-glass @class(['shrink-0 text-zinc-400', 'ms-3' => $isLarge, 'ms-2 size-5' => ! $isLarge]) />

        <input
            id="live-search-{{ $size }}"
            type="search"
            wire:model.live.debounce.300ms="query"
            x-on:focus="open = true"
            x-on:input="open = true; active = -1"
            x-on:keydown.arrow-down.prevent="open = true; active = Math.min(active + 1, $refs.list ? $refs.list.children.length - 1 : -1)"
            x-on:keydown.arrow-up.prevent="active = Math.max(active - 1, -1)"
            x-on:keydown.enter="if (active >= 0 && $refs.list) { $event.preventDefault(); $refs.list.children[active]?.querySelector('a')?.click() }"
            autocomplete="off"
            maxlength="100"
            placeholder="Cari “rendang” atau bahan seperti “santan”..."
            role="combobox"
            aria-autocomplete="list"
            aria-controls="live-search-results-{{ $size }}"
            x-bind:aria-expanded="open.toString()"
            @class([
                'w-full min-w-0 border-0 bg-transparent focus:outline-none focus:ring-0',
                'py-3 text-base' => $isLarge,
                'py-2 text-sm' => ! $isLarge,
            ])
        >

        {{-- Indikator memuat (hanya saat Livewire sedang mencari) --}}
        <span wire:loading wire:target="query" class="shrink-0 text-zinc-400" aria-hidden="true">
            <flux:icon.arrow-path class="size-5 animate-spin" />
        </span>

        <flux:button type="submit" variant="primary" class="!rounded-pill shrink-0" :size="$isLarge ? 'base' : 'sm'">Cari</flux:button>
    </form>

    {{-- ========================= DROPDOWN HASIL ========================= --}}
    @if (mb_strlen(trim($query)) >= 2)
        <div
            x-show="open"
            x-transition.opacity
            id="live-search-results-{{ $size }}"
            class="surface absolute inset-x-0 top-full z-50 mt-2 overflow-hidden text-left shadow-card-hover"
        >
            @if ($results->isEmpty())
                <p class="px-5 py-6 text-center text-sm text-zinc-600 dark:text-zinc-400">
                    Tidak ada resep untuk “{{ $query }}”. Coba nama bahan lain.
                </p>
            @else
                <ul x-ref="list" role="listbox" class="divide-y divide-terakota-100 dark:divide-zinc-700">
                    @foreach ($results as $index => $recipe)
                        <li role="option" wire:key="hasil-{{ $recipe->id }}" x-bind:aria-selected="(active === {{ $index }}).toString()">
                            <a
                                href="{{ route('recipes.show', $recipe) }}"
                                class="flex items-center gap-3 px-4 py-3 transition hover:bg-terakota-50 dark:hover:bg-zinc-700/60"
                                x-bind:class="{ 'bg-terakota-50 dark:bg-zinc-700/60': active === {{ $index }} }"
                            >
                                <img src="{{ $recipe->image_url }}" alt="" class="size-12 shrink-0 rounded-lg object-cover">
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate font-semibold">{{ $recipe->title }}</span>
                                    <span class="block truncate text-xs text-zinc-500 dark:text-zinc-400">
                                        {{ $recipe->category->icon }} {{ $recipe->category->name }} · {{ $recipe->cooking_time_label }}
                                        @if (! $this->matchesTitle($recipe) && $recipe->ingredients->isNotEmpty())
                                            · cocok di bahan: <strong class="text-terakota dark:text-terakota-400">{{ $recipe->ingredients->first()->name }}</strong>
                                        @endif
                                    </span>
                                </span>
                                @if ($recipe->average_rating > 0)
                                    <span class="shrink-0 text-sm font-semibold text-amber-600">★ {{ number_format($recipe->average_rating, 1, ',', '') }}</span>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>

                <a href="{{ $this->fullResultsUrl() }}" class="block bg-krem/70 px-4 py-3 text-center text-sm font-semibold text-terakota hover:underline dark:bg-zinc-900/60 dark:text-terakota-400">
                    Lihat semua hasil untuk “{{ $query }}” →
                </a>
            @endif
        </div>
    @endif
</div>
