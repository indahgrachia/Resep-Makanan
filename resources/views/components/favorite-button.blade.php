{{--
    Tombol favorit (hati) tanpa reload halaman.
        <x-favorite-button :recipe="$recipe" :favorited="$recipe->is_favorited" />

    - User login : klik → fetch POST ke route recipes.favorite → hati "meletup" + toast.
    - Tamu       : diarahkan ke halaman login.
    Logika JavaScript ada di resources/js/app.js (Alpine.data('favoriteButton')).
--}}
@props([
    'recipe',
    'favorited' => false,
    'size' => 'md',
    'withLabel' => false,
])

@php
    $buttonSize = $withLabel ? 'h-10 px-4 gap-2' : ($size === 'sm' ? 'size-9' : 'size-11');
    $iconSize = $size === 'sm' ? 'size-5' : 'size-6';
    $heartPath = 'M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z';
    $baseClasses = "relative z-10 inline-flex shrink-0 items-center justify-center rounded-full bg-white/90 text-arang shadow-card backdrop-blur transition hover:scale-105 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-cabai dark:bg-zinc-800/90 dark:text-zinc-100 {$buttonSize}";
@endphp

@auth
    <button
        type="button"
        x-data="favoriteButton({ url: @js(route('recipes.favorite', $recipe)), favorited: @js((bool) $favorited) })"
        x-on:click.prevent="toggle()"
        x-bind:aria-pressed="favorited.toString()"
        x-bind:aria-label="favorited ? 'Hapus dari favorit' : 'Simpan ke favorit'"
        x-bind:disabled="busy"
        {{ $attributes->class($baseClasses) }}
    >
        <svg
            viewBox="0 0 24 24"
            stroke-width="1.8"
            stroke="currentColor"
            class="{{ $iconSize }} transition-colors"
            x-bind:class="{ 'fill-cabai text-cabai': favorited, 'fill-transparent': ! favorited, 'animate-heart-pop': popping }"
            aria-hidden="true"
        >
            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $heartPath }}" />
        </svg>
        @if ($withLabel)
            <span class="text-sm font-semibold" x-text="favorited ? 'Tersimpan' : 'Simpan'"></span>
        @endif
    </button>
@else
    <a href="{{ route('login') }}" aria-label="Masuk untuk menyimpan favorit" {{ $attributes->class($baseClasses) }}>
        <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke="currentColor" class="{{ $iconSize }}" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $heartPath }}" />
        </svg>
        @if ($withLabel)
            <span class="text-sm font-semibold">Simpan</span>
        @endif
    </a>
@endauth
