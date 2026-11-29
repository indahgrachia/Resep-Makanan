<x-layouts::app :title="$recipe->title">
    {{-- ========================= BREADCRUMB ========================= --}}
    <nav aria-label="Breadcrumb" class="mb-6 text-sm text-zinc-600 dark:text-zinc-400">
        <ol class="flex flex-wrap items-center gap-1.5">
            <li><a href="{{ route('home') }}" class="hover:text-terakota">Beranda</a></li>
            <li aria-hidden="true">/</li>
            <li>
                <a href="{{ route('recipes.index', ['kategori' => $recipe->category->slug]) }}" class="hover:text-terakota">
                    {{ $recipe->category->name }}
                </a>
            </li>
            <li aria-hidden="true">/</li>
            <li aria-current="page" class="truncate font-medium text-arang dark:text-zinc-200">{{ $recipe->title }}</li>
        </ol>
    </nav>

    <article>
        {{-- ========================= HERO ========================= --}}
        <div class="grid gap-8 lg:grid-cols-5 lg:items-start">
            <figure class="lg:col-span-3">
                <div class="overflow-hidden rounded-card bg-terakota-100 shadow-card dark:bg-zinc-800">
                    <img src="{{ $recipe->image_url }}" alt="Foto {{ $recipe->title }}" class="aspect-[4/3] w-full object-cover">
                </div>
                {{-- Kredit wajib untuk foto berlisensi Creative Commons (diisi seeder untuk resep contoh) --}}
                @if (filled($recipe->image_credit))
                    <figcaption class="mt-2 text-right text-xs text-zinc-500 dark:text-zinc-400">
                        Foto:
                        @if (filled($recipe->image_credit_url))
                            <a href="{{ $recipe->image_credit_url }}" target="_blank" rel="noopener" class="underline decoration-dotted hover:text-terakota">{{ $recipe->image_credit }}</a>
                        @else
                            {{ $recipe->image_credit }}
                        @endif
                        · Wikimedia Commons
                    </figcaption>
                @endif
            </figure>

            <div class="flex flex-col gap-5 lg:col-span-2">
                <div>
                    <a href="{{ route('recipes.index', ['kategori' => $recipe->category->slug]) }}" class="inline-flex items-center gap-1.5 rounded-pill bg-terakota-100 px-3 py-1 text-xs font-semibold text-terakota-800 dark:bg-terakota-900/40 dark:text-terakota-200">
                        <span aria-hidden="true">{{ $recipe->category->icon }}</span> {{ $recipe->category->name }}
                    </a>
                    <h1 class="mt-3 text-3xl font-semibold leading-tight sm:text-4xl">{{ $recipe->title }}</h1>
                    <a href="#ulasan" class="mt-3 inline-block">
                        <x-star-rating :rating="$recipe->average_rating" :count="$recipe->reviews_count" />
                    </a>
                </div>

                <p class="leading-relaxed text-zinc-700 dark:text-zinc-300">{{ $recipe->description }}</p>

                <p class="text-sm text-zinc-500 dark:text-zinc-400">
                    Oleh <span class="font-semibold text-arang dark:text-zinc-200">{{ $recipe->user->name }}</span>
                    <span class="text-zinc-400">{{ '@'.$recipe->user->username }}</span>
                    · {{ $recipe->created_at?->diffForHumans() }}
                </p>

                {{-- Info singkat --}}
                <dl class="grid grid-cols-3 gap-3">
                    <div class="surface p-3 text-center shadow-card">
                        <dt class="text-xs text-zinc-500 dark:text-zinc-400">Waktu</dt>
                        <dd class="mt-1 font-semibold">{{ $recipe->cooking_time_label }}</dd>
                    </div>
                    <div class="surface p-3 text-center shadow-card">
                        <dt class="text-xs text-zinc-500 dark:text-zinc-400">Porsi</dt>
                        <dd class="mt-1 font-semibold">{{ $recipe->servings }} orang</dd>
                    </div>
                    <div class="surface p-3 text-center shadow-card">
                        <dt class="text-xs text-zinc-500 dark:text-zinc-400">Kesulitan</dt>
                        <dd class="mt-1">
                            <span class="rounded-pill px-2 py-0.5 text-sm font-semibold {{ $recipe->difficulty->badgeClasses() }}">{{ $recipe->difficulty->label() }}</span>
                        </dd>
                    </div>
                </dl>

                {{-- Aksi --}}
                <div
                    class="flex flex-wrap items-center gap-2"
                    x-data="{ count: {{ (int) $recipe->favorited_by_count }} }"
                    x-on:favorite-toggled="count = $event.detail.count"
                >
                    <flux:button :href="route('recipes.cook', $recipe)" icon="play" variant="primary">Mode Memasak</flux:button>
                    <x-favorite-button :recipe="$recipe" :favorited="(bool) $recipe->is_favorited" :with-label="true" />
                    <span class="text-sm text-zinc-500 dark:text-zinc-400"><span x-text="count">{{ $recipe->favorited_by_count }}</span> orang menyimpan</span>
                </div>

                @canany(['update', 'delete'], $recipe)
                    <div class="flex flex-wrap gap-2 border-t border-terakota-100 pt-4 dark:border-zinc-700">
                        @can('update', $recipe)
                            <flux:button :href="route('recipes.edit', $recipe)" icon="pencil-square" size="sm">Ubah resep</flux:button>
                        @endcan
                        @can('delete', $recipe)
                            <form method="POST" action="{{ route('recipes.destroy', $recipe) }}" onsubmit="return confirm(@js('Hapus resep “'.$recipe->title.'”? Tindakan ini tidak bisa dibatalkan.'))">
                                @csrf
                                @method('DELETE')
                                <flux:button type="submit" icon="trash" size="sm" variant="danger">Hapus</flux:button>
                            </form>
                        @endcan
                    </div>
                @endcanany
            </div>
        </div>

        {{-- ===================== BAHAN & LANGKAH ===================== --}}
        <div class="mt-12 grid gap-8 lg:grid-cols-3">
            {{-- Pengatur porsi: logika di resources/js/app.js (Alpine.data('servingScaler')) --}}
            <aside
                aria-labelledby="judul-bahan"
                class="surface h-fit p-6 shadow-card lg:sticky lg:top-24"
                x-data="servingScaler({ base: {{ $recipe->servings }}, ingredients: @js($recipe->scalableIngredients()) })"
            >
                <div class="flex items-center justify-between gap-3">
                    <h2 id="judul-bahan" class="text-2xl font-semibold">Bahan</h2>

                    <div class="flex items-center gap-1 rounded-pill bg-krem p-1 dark:bg-zinc-900" role="group" aria-label="Atur jumlah porsi">
                        <button type="button" x-on:click="decrease()" x-bind:disabled="servings <= 1" class="flex size-8 items-center justify-center rounded-full bg-white text-lg font-bold text-terakota shadow-card transition hover:scale-105 disabled:opacity-40 dark:bg-zinc-800" aria-label="Kurangi porsi">−</button>
                        <output class="min-w-16 text-center text-sm font-semibold" aria-live="polite">
                            <span x-text="servings">{{ $recipe->servings }}</span> porsi
                        </output>
                        <button type="button" x-on:click="increase()" x-bind:disabled="servings >= 50" class="flex size-8 items-center justify-center rounded-full bg-white text-lg font-bold text-terakota shadow-card transition hover:scale-105 disabled:opacity-40 dark:bg-zinc-800" aria-label="Tambah porsi">+</button>
                    </div>
                </div>

                <p class="mt-2 text-sm text-zinc-500 dark:text-zinc-400" x-show="servings === base">Takaran untuk {{ $recipe->servings }} porsi (resep asli).</p>
                <p class="mt-2 text-sm text-kunyit" x-show="servings !== base" x-cloak>
                    Takaran disesuaikan dari {{ $recipe->servings }} porsi.
                    <button type="button" x-on:click="reset()" class="font-semibold underline">Kembalikan</button>
                </p>

                <ul class="mt-4 divide-y divide-dashed divide-terakota-100 dark:divide-zinc-700">
                    @foreach ($recipe->ingredients as $ingredient)
                        {{-- Klik bahan untuk mencoretnya (penanda "sudah disiapkan") --}}
                        <li class="py-2.5" x-data="{ done: false }">
                            <button type="button" x-on:click="done = ! done" x-bind:aria-pressed="done.toString()" class="flex w-full items-baseline gap-3 text-left" x-bind:class="{ 'opacity-50 line-through': done }">
                                <span class="mt-1.5 size-2 shrink-0 rounded-full bg-terakota" aria-hidden="true"></span>
                                <span>
                                    @if ($ingredient->quantity_label !== null)
                                        <strong class="font-semibold transition-colors" x-text="amount({{ $loop->index }})" x-bind:class="{ 'text-kunyit': servings !== base }">{{ $ingredient->quantity_label }} {{ $ingredient->unit }}</strong>
                                        {{ $ingredient->name }}
                                    @else
                                        {{ $ingredient->name }} <span class="text-zinc-500 dark:text-zinc-400">{{ $ingredient->unit ?? 'secukupnya' }}</span>
                                    @endif
                                </span>
                            </button>
                        </li>
                    @endforeach
                </ul>
            </aside>

            <section aria-labelledby="judul-langkah" class="lg:col-span-2">
                <h2 id="judul-langkah" class="text-2xl font-semibold">Cara memasak</h2>

                <ol class="mt-6 space-y-6">
                    @foreach ($recipe->steps as $step)
                        <li class="flex gap-4">
                            <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-terakota font-display text-lg font-semibold text-white shadow-card" aria-hidden="true">
                                {{ $loop->iteration }}
                            </span>
                            <div class="flex-1 pt-1.5">
                                <span class="sr-only">Langkah {{ $loop->iteration }}:</span>
                                <p class="leading-relaxed">{{ $step->instruction }}</p>
                                @if ($step->hasTimer())
                                    <span class="mt-2 inline-flex items-center gap-1 rounded-pill bg-kunyit-soft px-3 py-1 text-xs font-semibold text-amber-800 dark:bg-kunyit/20 dark:text-amber-200">
                                        <flux:icon.clock variant="micro" /> {{ $step->timer_minutes }} menit
                                    </span>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ol>

                <div class="mt-8 rounded-card border-2 border-dashed border-terakota-200 p-5 text-center dark:border-zinc-700">
                    <p class="font-display text-lg font-semibold">Siap mulai masak?</p>
                    <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">Mode Memasak menampilkan satu langkah per layar, lengkap dengan timer.</p>
                    <flux:button :href="route('recipes.cook', $recipe)" icon="play" variant="primary" class="mt-4">Mulai Mode Memasak</flux:button>
                </div>
            </section>
        </div>
    </article>

    {{-- ========================= ULASAN ========================= --}}
    <section id="ulasan" aria-labelledby="judul-ulasan" class="mt-16 scroll-mt-24">
        <h2 id="judul-ulasan" class="text-2xl font-semibold sm:text-3xl">Ulasan</h2>

        <div class="mt-6 grid gap-8 lg:grid-cols-3">
            {{-- Ringkasan rating --}}
            <div class="surface h-fit p-6 shadow-card">
                <p class="font-display text-5xl font-semibold">{{ number_format($recipe->average_rating, 1, ',', '') }}</p>
                <x-star-rating :rating="$recipe->average_rating" size="lg" class="mt-2" />
                <p class="mt-2 text-sm text-zinc-500 dark:text-zinc-400">dari {{ $recipe->reviews_count }} ulasan</p>

                <ul class="mt-5 space-y-2" aria-label="Sebaran rating">
                    @foreach ($ratingBreakdown as $star => $total)
                        @php $percent = $recipe->reviews_count > 0 ? round($total / $recipe->reviews_count * 100) : 0; @endphp
                        <li class="flex items-center gap-2 text-sm">
                            <span class="w-6 text-right tabular-nums">{{ $star }}★</span>
                            <span class="h-2 flex-1 overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-700">
                                <span class="block h-full rounded-full bg-kunyit" style="width: {{ $percent }}%"></span>
                            </span>
                            <span class="w-6 tabular-nums text-zinc-500 dark:text-zinc-400">{{ $total }}</span>
                        </li>
                    @endforeach
                </ul>

                {{-- Form ulasan / status ulasan untuk pengunjung ini --}}
                <div class="mt-6 border-t border-terakota-100 pt-5 text-sm dark:border-zinc-700">
                    @guest
                        <p class="text-zinc-600 dark:text-zinc-400">Pernah mencoba resep ini?</p>
                        <flux:button :href="route('login')" class="mt-2 w-full">Masuk untuk memberi ulasan</flux:button>
                    @else
                        @if ($userReview)
                            <p class="text-pandan dark:text-lime-300">✓ Kamu sudah memberi ulasan untuk resep ini.</p>
                        @elseif (auth()->id() === $recipe->user_id)
                            <p class="text-zinc-600 dark:text-zinc-400">Ini resepmu. Ulasan diberikan oleh juru masak lain.</p>
                        @elseif ($canReview)
                            <form method="POST" action="{{ route('recipes.reviews.store', $recipe) }}" class="space-y-3" x-data="{ sending: false }" x-on:submit="sending = true">
                                @csrf
                                <p class="font-semibold">Beri rating resep ini</p>

                                <x-star-rating name="rating" :value="old('rating')" size="lg" />
                                @error('rating') <p class="text-cabai">{{ $message }}</p> @enderror

                                <div>
                                    <label for="comment" class="sr-only">Ulasan</label>
                                    <textarea
                                        id="comment"
                                        name="comment"
                                        rows="3"
                                        maxlength="1000"
                                        placeholder="Ceritakan hasil masakanmu (opsional)"
                                        class="w-full rounded-xl border border-zinc-200 bg-white px-3 py-2 focus:border-terakota focus:outline-none focus:ring-2 focus:ring-terakota/30 dark:border-zinc-700 dark:bg-zinc-900"
                                    >{{ old('comment') }}</textarea>
                                    @error('comment') <p class="text-cabai">{{ $message }}</p> @enderror
                                </div>

                                <flux:button type="submit" variant="primary" class="w-full" x-bind:disabled="sending">
                                    <span x-text="sending ? 'Mengirim…' : 'Kirim ulasan'">Kirim ulasan</span>
                                </flux:button>
                            </form>
                        @endif
                    @endguest
                </div>
            </div>

            {{-- Daftar ulasan --}}
            <div class="lg:col-span-2">
                @forelse ($recipe->reviews as $review)
                    <article class="flex gap-4 border-b border-terakota-100 py-5 first:pt-0 dark:border-zinc-700">
                        <flux:avatar :name="$review->user->name" :initials="$review->user->initials()" color="auto" />
                        <div class="flex-1">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <p class="font-semibold">{{ $review->user->name }}</p>
                                    <p class="text-xs text-zinc-500 dark:text-zinc-400">
                                        <time datetime="{{ $review->created_at?->toIso8601String() }}">{{ $review->created_at?->diffForHumans() }}</time>
                                    </p>
                                </div>
                                <x-star-rating :rating="$review->rating" size="sm" />
                            </div>
                            @if (filled($review->comment))
                                <p class="mt-2 leading-relaxed text-zinc-700 dark:text-zinc-300">{{ $review->comment }}</p>
                            @endif
                            @can('delete', $review)
                                <form method="POST" action="{{ route('reviews.destroy', $review) }}" class="mt-2" onsubmit="return confirm('Hapus ulasan ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-medium text-cabai hover:underline">Hapus ulasan</button>
                                </form>
                            @endcan
                        </div>
                    </article>
                @empty
                    <div class="surface px-6 py-10 text-center shadow-card">
                        <p class="text-4xl" aria-hidden="true">⭐</p>
                        <p class="mt-2 font-semibold">Belum ada ulasan</p>
                        <p class="text-sm text-zinc-600 dark:text-zinc-400">Jadilah yang pertama mencoba dan memberi bintang!</p>
                    </div>
                @endforelse
            </div>
        </div>
    </section>

    {{-- ===================== RESEP SERUPA ===================== --}}
    @if ($relatedRecipes->isNotEmpty())
        <section aria-labelledby="judul-serupa" class="mt-16">
            <h2 id="judul-serupa" class="mb-6 text-2xl font-semibold sm:text-3xl">Resep {{ Str::lower($recipe->category->name) }} lainnya</h2>
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($relatedRecipes as $related)
                    <x-recipe-card :recipe="$related" />
                @endforeach
            </div>
        </section>
    @endif
</x-layouts::app>
