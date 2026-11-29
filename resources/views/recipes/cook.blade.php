{{--
    Mode Memasak — halaman fokus tanpa header/footer situs.
    Logika (langkah, timer, keyboard, swipe, layar penuh) ada di resources/js/app.js → Alpine.data('cookMode').
    Keyboard: → langkah berikutnya, ← sebelumnya, Spasi = mulai/jeda timer.
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head', ['title' => 'Memasak: '.$recipe->title])
    </head>
    <body class="min-h-svh bg-zinc-950 font-sans text-zinc-100 antialiased">
        <div
            x-data="cookMode({ steps: @js($steps) })"
            x-on:keydown.window="onKeydown($event)"
            x-on:touchstart.passive="onTouchStart($event)"
            x-on:touchend="onTouchEnd($event)"
            class="flex min-h-svh flex-col"
        >
            {{-- ============================ ATAS ============================ --}}
            <header class="flex items-center gap-3 px-4 py-3 sm:px-8">
                <a href="{{ route('recipes.show', $recipe) }}" class="inline-flex items-center gap-1.5 rounded-pill px-3 py-2 text-sm font-medium text-zinc-300 hover:bg-zinc-800">
                    <flux:icon.x-mark variant="mini" /> Keluar
                </a>

                <div class="min-w-0 flex-1 text-center">
                    <p class="truncate font-display text-lg font-semibold">{{ $recipe->title }}</p>
                    <p class="text-xs text-zinc-400" x-show="! finished">
                        Langkah <span x-text="index + 1">1</span> dari {{ count($steps) }}
                    </p>
                </div>

                <button type="button" x-on:click="showIngredients = ! showIngredients" class="inline-flex items-center gap-1.5 rounded-pill px-3 py-2 text-sm font-medium text-zinc-300 hover:bg-zinc-800" x-bind:aria-expanded="showIngredients.toString()" aria-controls="laci-bahan">
                    <flux:icon.list-bullet variant="mini" /> <span class="max-sm:sr-only">Bahan</span>
                </button>
                <button type="button" x-on:click="toggleFullscreen()" class="rounded-pill p-2 text-zinc-300 hover:bg-zinc-800" x-bind:aria-label="isFullscreen ? 'Keluar layar penuh' : 'Layar penuh'">
                    <flux:icon.arrows-pointing-out variant="mini" x-show="! isFullscreen" />
                    <flux:icon.arrows-pointing-in variant="mini" x-show="isFullscreen" x-cloak />
                </button>
            </header>

            {{-- Progress --}}
            <div class="h-1.5 bg-zinc-800" role="progressbar" aria-label="Kemajuan memasak" aria-valuemin="0" aria-valuemax="100" x-bind:aria-valuenow="progress">
                <div class="h-full bg-terakota-500 transition-all duration-500" x-bind:style="`width: ${progress}%`"></div>
            </div>

            {{-- ============================ LANGKAH ============================ --}}
            <main class="flex flex-1 items-center justify-center px-5 py-8 sm:px-10">
                @if (count($steps) === 0)
                    <p class="text-zinc-400">Resep ini belum punya langkah memasak.</p>
                @else
                    {{-- Langkah aktif --}}
                    <template x-if="! finished">
                        <section class="w-full max-w-3xl animate-fade-up text-center" aria-live="polite">
                            <span class="mx-auto flex size-16 items-center justify-center rounded-full bg-terakota-500 font-display text-3xl font-semibold text-white" x-text="current.number"></span>

                            <p class="mt-8 font-display text-2xl leading-snug sm:text-4xl sm:leading-snug" x-text="current.instruction"></p>

                            {{-- Timer (hanya bila langkah punya timer) --}}
                            <div x-show="current.timer_minutes" class="mx-auto mt-10 max-w-sm rounded-card bg-zinc-900 p-6">
                                <p class="text-sm text-zinc-400">Timer langkah ini</p>
                                <p
                                    class="mt-1 font-display text-6xl font-semibold tabular-nums transition-colors"
                                    x-bind:class="remaining === 0 ? 'text-pandan animate-pulse' : (running ? 'text-kunyit' : 'text-zinc-100')"
                                    x-text="timeLabel"
                                    role="timer"
                                ></p>
                                <div class="mt-5 flex items-center justify-center gap-2">
                                    <button type="button" x-on:click="running ? pauseTimer() : startTimer()" class="inline-flex min-w-28 items-center justify-center gap-2 rounded-pill bg-kunyit px-5 py-2.5 font-semibold text-zinc-950 hover:brightness-110">
                                        <span x-text="running ? 'Jeda' : (remaining === 0 ? 'Ulangi' : 'Mulai')"></span>
                                    </button>
                                    <button type="button" x-on:click="addMinute()" class="rounded-pill bg-zinc-800 px-4 py-2.5 text-sm font-medium hover:bg-zinc-700">+1 menit</button>
                                    <button type="button" x-on:click="resetTimer()" class="rounded-pill bg-zinc-800 px-4 py-2.5 text-sm font-medium hover:bg-zinc-700">Reset</button>
                                </div>
                            </div>
                        </section>
                    </template>

                    {{-- Layar selesai --}}
                    <template x-if="finished">
                        <section class="max-w-lg animate-fade-up text-center">
                            <p class="text-7xl" aria-hidden="true">🎉</p>
                            <h1 class="mt-6 font-display text-4xl font-semibold">Masakan siap disajikan!</h1>
                            <p class="mt-3 text-zinc-400">Bagaimana hasilnya? Bantu juru masak lain dengan memberi ulasan.</p>
                            <div class="mt-8 flex flex-wrap justify-center gap-3">
                                <a href="{{ route('recipes.show', $recipe) }}#ulasan" class="rounded-pill bg-terakota-500 px-6 py-3 font-semibold text-white hover:bg-terakota-600">Beri ulasan ⭐</a>
                                <button type="button" x-on:click="restart()" class="rounded-pill bg-zinc-800 px-6 py-3 font-semibold hover:bg-zinc-700">Masak lagi dari awal</button>
                            </div>
                        </section>
                    </template>
                @endif
            </main>

            {{-- ============================ NAVIGASI ============================ --}}
            <footer class="grid grid-cols-2 gap-3 px-4 pb-6 sm:px-8" x-show="! finished">
                <button type="button" x-on:click="prev()" x-bind:disabled="index === 0" class="rounded-card bg-zinc-900 py-5 text-lg font-semibold hover:bg-zinc-800 disabled:opacity-30">
                    ← Sebelumnya
                </button>
                <button type="button" x-on:click="next()" class="rounded-card bg-terakota-500 py-5 text-lg font-semibold text-white hover:bg-terakota-600">
                    <span x-text="index === steps.length - 1 ? 'Selesai ✓' : 'Berikutnya →'">Berikutnya →</span>
                </button>
                <p class="col-span-2 text-center text-xs text-zinc-500 max-sm:hidden">Tips: tombol ← → untuk pindah langkah, Spasi untuk timer.</p>
                <p class="col-span-2 text-center text-xs text-zinc-500 sm:hidden">Geser layar ke kiri/kanan untuk pindah langkah.</p>
            </footer>

            {{-- ========================= LACI BAHAN ========================= --}}
            <div x-show="showIngredients" x-cloak class="fixed inset-0 z-40 bg-black/60" x-on:click="showIngredients = false" x-transition.opacity></div>
            <aside
                id="laci-bahan"
                x-show="showIngredients"
                x-cloak
                x-transition:enter="transition duration-200 ease-out"
                x-transition:enter-start="translate-x-full"
                x-transition:enter-end="translate-x-0"
                x-transition:leave="transition duration-150 ease-in"
                x-transition:leave-start="translate-x-0"
                x-transition:leave-end="translate-x-full"
                class="fixed inset-y-0 right-0 z-50 w-full max-w-sm overflow-y-auto bg-zinc-900 p-6 shadow-2xl"
                aria-label="Daftar bahan"
            >
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="font-display text-2xl font-semibold">Bahan</h2>
                    <button type="button" x-on:click="showIngredients = false" class="rounded-full p-2 hover:bg-zinc-800" aria-label="Tutup daftar bahan">
                        <flux:icon.x-mark />
                    </button>
                </div>
                <p class="mb-3 text-sm text-zinc-400">Untuk {{ $recipe->servings }} porsi</p>
                <ul class="space-y-2">
                    @foreach ($ingredients as $text)
                        <li class="flex gap-2"><span class="text-terakota-400">•</span> {{ $text }}</li>
                    @endforeach
                </ul>
            </aside>
        </div>

        <x-toast />

        @fluxScripts
    </body>
</html>
