{{-- Judul + navigasi tab panel admin. Variabel: $title, $subtitle (opsional) --}}
<header class="mb-8">
    <p class="text-sm font-semibold uppercase tracking-widest text-terakota dark:text-terakota-400">🛡️ Panel Admin</p>
    <h1 class="mt-1 text-3xl font-semibold sm:text-4xl">{{ $title }}</h1>
    @isset($subtitle)
        <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ $subtitle }}</p>
    @endisset

    <nav aria-label="Menu admin" class="mt-6 flex gap-1 border-b border-terakota-100 dark:border-zinc-700">
        @foreach ([
            ['route' => 'admin.categories.index', 'active' => 'admin.categories.*', 'label' => 'Kategori', 'icon' => 'tag'],
            ['route' => 'admin.moderation', 'active' => 'admin.moderation', 'label' => 'Moderasi', 'icon' => 'flag'],
        ] as $item)
            @php $isActive = request()->routeIs($item['active']); @endphp
            <a
                href="{{ route($item['route']) }}"
                @class([
                    '-mb-px inline-flex items-center gap-2 border-b-2 px-4 py-2.5 text-sm font-semibold transition',
                    'border-terakota text-terakota dark:border-terakota-400 dark:text-terakota-400' => $isActive,
                    'border-transparent text-zinc-500 hover:text-arang dark:hover:text-zinc-200' => ! $isActive,
                ])
                @if ($isActive) aria-current="page" @endif
            >
                <flux:icon :name="$item['icon']" variant="mini" />
                {{ $item['label'] }}
            </a>
        @endforeach
    </nav>
</header>
