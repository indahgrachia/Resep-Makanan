{{--
    Bintang rating.

    Mode tampil (default):
        <x-star-rating :rating="4.3" :count="12" />

    Mode input (untuk form ulasan) — cukup beri atribut name:
        <x-star-rating name="rating" :value="old('rating')" size="lg" />
--}}
@props([
    'rating' => 0,
    'count' => null,
    'size' => 'md',
    'name' => null,
    'value' => null,
])

@php
    $iconSize = match ($size) {
        'sm' => 'size-4',
        'lg' => 'size-8',
        default => 'size-5',
    };
    $starPath = 'M10.868 2.884c-.321-.772-1.415-.772-1.736 0l-1.83 4.401-4.753.381c-.833.067-1.171 1.107-.536 1.651l3.62 3.102-1.106 4.637c-.194.813.691 1.456 1.405 1.02L10 15.591l4.069 2.485c.713.436 1.598-.207 1.404-1.02l-1.106-4.637 3.62-3.102c.635-.544.297-1.584-.536-1.65l-4.752-.382-1.831-4.401Z';
@endphp

@if ($name)
    {{-- ======================= MODE INPUT ======================= --}}
    <div
        x-data="{
            value: @js((int) $value),
            hover: 0,
            labels: ['', 'Kurang', 'Lumayan', 'Enak', 'Enak banget', 'Sempurna!'],
        }"
        {{ $attributes->class('flex flex-wrap items-center gap-1') }}
        role="radiogroup"
        aria-label="Pilih rating 1 sampai 5 bintang"
    >
        @for ($i = 1; $i <= 5; $i++)
            <label class="cursor-pointer rounded-md focus-within:ring-2 focus-within:ring-kunyit" x-on:mouseenter="hover = {{ $i }}" x-on:mouseleave="hover = 0">
                <input type="radio" name="{{ $name }}" value="{{ $i }}" class="sr-only" x-model.number="value" @checked((int) $value === $i)>
                <svg
                    viewBox="0 0 20 20"
                    fill="currentColor"
                    class="{{ $iconSize }} transition duration-150 hover:scale-110"
                    :class="(hover || value) >= {{ $i }} ? 'text-kunyit' : 'text-zinc-300 dark:text-zinc-600'"
                    aria-hidden="true"
                >
                    <path fill-rule="evenodd" d="{{ $starPath }}" clip-rule="evenodd" />
                </svg>
                <span class="sr-only">{{ $i }} bintang</span>
            </label>
        @endfor
        <span class="ms-2 text-sm font-medium text-zinc-600 dark:text-zinc-300" x-text="labels[hover || value]"></span>
    </div>
@else
    {{-- ======================= MODE TAMPIL ======================= --}}
    <div {{ $attributes->class('flex items-center gap-1.5') }}>
        <div class="flex" role="img" aria-label="Rating {{ number_format((float) $rating, 1, ',', '') }} dari 5">
            @for ($i = 1; $i <= 5; $i++)
                @php
                    // Persentase isi bintang ke-i (mendukung setengah bintang, mis. 4,5)
                    $fill = (int) round(max(0, min(1, (float) $rating - ($i - 1))) * 100);
                @endphp
                <span class="relative inline-block {{ $iconSize }}">
                    <svg viewBox="0 0 20 20" fill="currentColor" class="absolute inset-0 {{ $iconSize }} text-zinc-300 dark:text-zinc-600" aria-hidden="true">
                        <path fill-rule="evenodd" d="{{ $starPath }}" clip-rule="evenodd" />
                    </svg>
                    <span class="absolute inset-y-0 left-0 overflow-hidden" style="width: {{ $fill }}%">
                        <svg viewBox="0 0 20 20" fill="currentColor" class="{{ $iconSize }} text-kunyit" aria-hidden="true">
                            <path fill-rule="evenodd" d="{{ $starPath }}" clip-rule="evenodd" />
                        </svg>
                    </span>
                </span>
            @endfor
        </div>

        @if (! is_null($count))
            @if ($count > 0)
                <span class="text-sm font-semibold">{{ number_format((float) $rating, 1, ',', '') }}</span>
                <span class="text-xs text-zinc-500 dark:text-zinc-400">({{ $count }})</span>
            @else
                <span class="text-xs text-zinc-500 dark:text-zinc-400">Belum ada ulasan</span>
            @endif
        @endif
    </div>
@endif
