<x-layouts::app title="Kelola Kategori">
    @include('admin.partials.header', [
        'title' => 'Kategori',
        'subtitle' => $categories->count().' kategori · '.$categories->sum('recipes_count').' resep',
    ])

    <div class="mb-6 flex justify-end">
        <flux:button :href="route('admin.categories.create')" icon="plus" variant="primary">Tambah kategori</flux:button>
    </div>

    @if ($categories->isEmpty())
        <div class="surface px-6 py-16 text-center shadow-card">
            <p class="text-5xl" aria-hidden="true">🏷️</p>
            <p class="mt-3 font-semibold">Belum ada kategori</p>
        </div>
    @else
        <div class="surface overflow-hidden shadow-card">
            <table class="w-full text-left text-sm">
                <thead class="bg-krem/70 text-xs uppercase tracking-wide text-zinc-500 dark:bg-zinc-900/60 dark:text-zinc-400">
                    <tr>
                        <th scope="col" class="px-4 py-3">Kategori</th>
                        <th scope="col" class="px-4 py-3 max-sm:hidden">Slug</th>
                        <th scope="col" class="px-4 py-3 text-right">Resep</th>
                        <th scope="col" class="px-4 py-3 text-right"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-terakota-100 dark:divide-zinc-700">
                    @foreach ($categories as $category)
                        <tr>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center gap-2 font-semibold">
                                    <span class="flex size-9 items-center justify-center rounded-xl bg-terakota-50 text-lg dark:bg-zinc-900" aria-hidden="true">{{ $category->icon }}</span>
                                    {{ $category->name }}
                                </span>
                            </td>
                            <td class="px-4 py-3 font-mono text-xs text-zinc-500 max-sm:hidden">{{ $category->slug }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">
                                <a href="{{ route('recipes.index', ['kategori' => $category->slug]) }}" class="hover:text-terakota hover:underline">{{ $category->recipes_count }}</a>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex justify-end gap-1">
                                    <flux:button :href="route('admin.categories.edit', $category)" size="sm" variant="ghost" icon="pencil-square" aria-label="Ubah {{ $category->name }}" />

                                    @php
                                        // Pesan konfirmasi menyebut jumlah resep yang ikut terhapus.
                                        $confirmMessage = $category->recipes_count > 0
                                            ? "Hapus kategori “{$category->name}”?\n\n⚠️ {$category->recipes_count} resep di kategori ini (beserta bahan, langkah, ulasan, dan fotonya) IKUT TERHAPUS dan tidak bisa dikembalikan."
                                            : "Hapus kategori “{$category->name}”?";
                                    @endphp
                                    <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" onsubmit="return confirm(@js($confirmMessage))">
                                        @csrf
                                        @method('DELETE')
                                        <flux:button type="submit" size="sm" variant="ghost" icon="trash" class="!text-cabai" aria-label="Hapus {{ $category->name }}" />
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <p class="mt-4 text-xs text-zinc-500 dark:text-zinc-400">
            ⚠️ Menghapus kategori juga menghapus semua resep di dalamnya. Pertimbangkan memindahkan resep atau mengganti nama kategori saja.
        </p>
    @endif
</x-layouts::app>
