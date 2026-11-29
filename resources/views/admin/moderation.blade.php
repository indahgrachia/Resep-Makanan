<x-layouts::app title="Moderasi">
    @include('admin.partials.header', [
        'title' => 'Moderasi',
        'subtitle' => 'Tinjau resep dan ulasan terbaru. Hapus konten yang melanggar aturan.',
    ])

    {{-- ========================= STATISTIK ========================= --}}
    <dl class="mb-8 grid grid-cols-2 gap-4 lg:grid-cols-4">
        @foreach ([
            ['label' => 'Resep', 'value' => $stats['recipes'], 'icon' => '📖'],
            ['label' => 'Ulasan', 'value' => $stats['reviews'], 'icon' => '⭐'],
            ['label' => 'Pengguna', 'value' => $stats['users'], 'icon' => '👩‍🍳'],
            ['label' => 'Ulasan ≤ 2★', 'value' => $stats['lowReviews'], 'icon' => '⚠️'],
        ] as $stat)
            <div class="surface p-4 shadow-card">
                <dt class="flex items-center gap-2 text-sm text-zinc-500 dark:text-zinc-400"><span aria-hidden="true">{{ $stat['icon'] }}</span>{{ $stat['label'] }}</dt>
                <dd class="mt-1 font-display text-3xl font-semibold tabular-nums">{{ number_format($stat['value'], 0, ',', '.') }}</dd>
            </div>
        @endforeach
    </dl>

    {{-- ========================= TAB + PENCARIAN ========================= --}}
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <nav aria-label="Jenis konten" class="inline-flex rounded-pill bg-white p-1 shadow-card dark:bg-zinc-800">
            @foreach (['resep' => 'Resep', 'ulasan' => 'Ulasan'] as $value => $label)
                <a
                    href="{{ route('admin.moderation', ['tab' => $value]) }}"
                    @class([
                        'rounded-pill px-5 py-2 text-sm font-semibold transition',
                        'bg-terakota text-white' => $tab === $value,
                        'text-zinc-600 hover:text-terakota dark:text-zinc-300' => $tab !== $value,
                    ])
                    @if ($tab === $value) aria-current="page" @endif
                >{{ $label }}</a>
            @endforeach
        </nav>

        <form method="GET" action="{{ route('admin.moderation') }}" class="flex flex-wrap items-center gap-2" role="search">
            <input type="hidden" name="tab" value="{{ $tab }}">
            @if ($tab === 'ulasan')
                <label class="inline-flex items-center gap-2 text-sm">
                    <input type="checkbox" name="rendah" value="1" @checked($onlyLowRatings) onchange="this.form.submit()" class="rounded border-zinc-300 text-terakota focus:ring-terakota">
                    Hanya rating rendah (≤ 2★)
                </label>
            @endif
            <label for="cari-moderasi" class="sr-only">Cari</label>
            <input
                id="cari-moderasi"
                type="search"
                name="q"
                value="{{ $keyword }}"
                maxlength="100"
                placeholder="{{ $tab === 'resep' ? 'Cari judul, bahan, atau penulis' : 'Cari isi ulasan atau nama' }}"
                class="h-10 w-64 rounded-pill border border-zinc-200 bg-white px-4 text-sm focus:border-terakota focus:outline-none focus:ring-2 focus:ring-terakota/30 dark:border-zinc-700 dark:bg-zinc-900"
            >
            <flux:button type="submit" size="sm" variant="primary">Cari</flux:button>
        </form>
    </div>

    {{-- ========================= TAB RESEP ========================= --}}
    @if ($tab === 'resep')
        <div class="surface overflow-x-auto shadow-card">
            <table class="w-full min-w-[640px] text-left text-sm">
                <thead class="bg-krem/70 text-xs uppercase tracking-wide text-zinc-500 dark:bg-zinc-900/60 dark:text-zinc-400">
                    <tr>
                        <th scope="col" class="px-4 py-3">Resep</th>
                        <th scope="col" class="px-4 py-3">Penulis</th>
                        <th scope="col" class="px-4 py-3">Rating</th>
                        <th scope="col" class="px-4 py-3">Dibuat</th>
                        <th scope="col" class="px-4 py-3 text-right"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-terakota-100 dark:divide-zinc-700">
                    @forelse ($recipes as $recipe)
                        <tr>
                            <td class="px-4 py-3">
                                <a href="{{ route('recipes.show', $recipe) }}" class="flex items-center gap-3 hover:text-terakota">
                                    <img src="{{ $recipe->image_url }}" alt="" class="size-10 shrink-0 rounded-lg object-cover">
                                    <span>
                                        <span class="block font-semibold">{{ $recipe->title }}</span>
                                        <span class="text-xs text-zinc-500">{{ $recipe->category->icon }} {{ $recipe->category->name }}</span>
                                    </span>
                                </a>
                            </td>
                            <td class="px-4 py-3">
                                {{ $recipe->user->name }}
                                <span class="block text-xs text-zinc-500">{{ '@'.$recipe->user->username }}</span>
                            </td>
                            <td class="px-4 py-3"><x-star-rating :rating="$recipe->average_rating" :count="$recipe->reviews_count" size="sm" /></td>
                            <td class="px-4 py-3 text-zinc-500">{{ $recipe->created_at?->translatedFormat('d M Y') }}</td>
                            <td class="px-4 py-3 text-right">
                                <form method="POST" action="{{ route('recipes.destroy', $recipe) }}" onsubmit="return confirm(@js('Hapus resep “'.$recipe->title.'” milik '.$recipe->user->name.'? Ulasan & favoritnya ikut terhapus.'))">
                                    @csrf
                                    @method('DELETE')
                                    <flux:button type="submit" size="sm" variant="danger" icon="trash">Hapus</flux:button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-10 text-center text-zinc-500">Tidak ada resep yang cocok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-8">{{ $recipes->links('partials.pagination') }}</div>
    @endif

    {{-- ========================= TAB ULASAN ========================= --}}
    @if ($tab === 'ulasan')
        <div class="space-y-3">
            @forelse ($reviews as $review)
                <article @class([
                    'surface flex flex-col gap-3 p-4 shadow-card sm:flex-row sm:items-start',
                    'border-l-4 border-cabai' => $review->rating <= 2,
                ])>
                    <div class="flex-1">
                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                            <x-star-rating :rating="$review->rating" size="sm" />
                            <span class="font-semibold">{{ $review->user->name }}</span>
                            <span class="text-xs text-zinc-500">{{ $review->created_at?->diffForHumans() }}</span>
                        </div>
                        <p class="mt-1 text-sm text-zinc-500">
                            di <a href="{{ route('recipes.show', $review->recipe) }}#ulasan" class="font-medium text-terakota hover:underline">{{ $review->recipe->title }}</a>
                        </p>
                        <p class="mt-2 leading-relaxed">
                            @if (filled($review->comment))
                                {{ $review->comment }}
                            @else
                                <span class="italic text-zinc-400">(tanpa komentar)</span>
                            @endif
                        </p>
                    </div>
                    <form method="POST" action="{{ route('reviews.destroy', $review) }}" onsubmit="return confirm(@js('Hapus ulasan dari '.$review->user->name.'?'))">
                        @csrf
                        @method('DELETE')
                        <flux:button type="submit" size="sm" variant="danger" icon="trash">Hapus</flux:button>
                    </form>
                </article>
            @empty
                <div class="surface px-6 py-10 text-center text-zinc-500 shadow-card">Tidak ada ulasan yang cocok.</div>
            @endforelse
        </div>

        <div class="mt-8">{{ $reviews->links('partials.pagination', ['noun' => 'ulasan']) }}</div>
    @endif
</x-layouts::app>
