{{--
    Kartu resep.
        <x-recipe-card :recipe="$recipe" />

    Wajib: $recipe dimuat dengan scope forCard() agar category, user,
    rating, dan status favorit sudah tersedia (tanpa query tambahan di Blade).
--}}
@props(['recipe'])

<article {{ $attributes->class('surface card-lift group relative flex flex-col overflow-hidden') }}>
    <div class="relative aspect-[4/3] overflow-hidden bg-terakota-100 dark:bg-zinc-700">
        <img
            src="{{ $recipe->image_url }}"
            alt="Foto {{ $recipe->title }}"
            loading="lazy"
            class="size-full object-cover transition duration-500 group-hover:scale-105"
        >

        <span class="absolute left-3 top-3 inline-flex items-center gap-1 rounded-pill bg-white/90 px-3 py-1 text-xs font-semibold text-arang shadow-card backdrop-blur dark:bg-zinc-900/80 dark:text-zinc-100">
            <span aria-hidden="true">{{ $recipe->category->icon }}</span>
            {{ $recipe->category->name }}
        </span>

        <div class="absolute right-3 top-3">
            <x-favorite-button :recipe="$recipe" :favorited="(bool) $recipe->is_favorited" size="sm" />
        </div>
    </div>

    <div class="flex flex-1 flex-col gap-2 p-4">
        <h3 class="font-display text-lg font-semibold leading-snug">
            {{-- after:absolute membuat seluruh kartu bisa diklik --}}
            <a href="{{ route('recipes.show', $recipe) }}" class="after:absolute after:inset-0 hover:text-terakota focus-visible:outline-none dark:hover:text-terakota-400">
                {{ $recipe->title }}
            </a>
        </h3>

        <p class="line-clamp-2 text-sm text-zinc-600 dark:text-zinc-400">{{ $recipe->excerpt }}</p>

        <div class="mt-auto flex flex-wrap items-center justify-between gap-2 pt-3">
            <x-star-rating :rating="$recipe->average_rating" :count="$recipe->reviews_count" size="sm" />

            <div class="flex items-center gap-2 text-xs">
                <span class="inline-flex items-center gap-1 text-zinc-600 dark:text-zinc-400">
                    <flux:icon.clock variant="micro" />
                    {{ $recipe->cooking_time_label }}
                </span>
                <span class="rounded-pill px-2 py-0.5 font-semibold {{ $recipe->difficulty->badgeClasses() }}">
                    {{ $recipe->difficulty->label() }}
                </span>
            </div>
        </div>
    </div>
</article>
