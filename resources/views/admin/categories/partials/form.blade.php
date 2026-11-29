{{-- Form kategori (dipakai create & edit). Variabel: $category, $icons, $action, $method --}}
@php
    $inputClass = 'w-full rounded-xl border border-zinc-200 bg-white px-4 py-2.5 text-sm focus:border-terakota focus:outline-none focus:ring-2 focus:ring-terakota/30 dark:border-zinc-700 dark:bg-zinc-900';
@endphp

<form
    method="POST"
    action="{{ $action }}"
    class="surface max-w-xl space-y-6 p-6 shadow-card sm:p-8"
    x-data="{ name: @js(old('name', $category->name ?? '')), icon: @js(old('icon', $category->icon)) }"
>
    @csrf
    @if ($method === 'PUT')
        @method('PUT')
    @endif

    <div>
        <label for="name" class="mb-1.5 block text-sm font-semibold">Nama kategori</label>
        <input id="name" name="name" type="text" x-model="name" required minlength="3" maxlength="50" placeholder="mis. Masakan Padang" class="{{ $inputClass }}">
        <p class="mt-1 text-xs text-zinc-500">Slug (alamat URL) dibuat otomatis dari nama.</p>
        @error('name') <p class="mt-1 text-sm text-cabai">{{ $message }}</p> @enderror
    </div>

    <fieldset>
        <legend class="mb-1.5 block text-sm font-semibold">Ikon</legend>
        <div class="flex flex-wrap gap-2" role="radiogroup" aria-label="Pilih ikon">
            @foreach ($icons as $emoji)
                <button
                    type="button"
                    x-on:click="icon = @js($emoji)"
                    x-bind:aria-checked="(icon === @js($emoji)).toString()"
                    role="radio"
                    class="flex size-11 items-center justify-center rounded-xl border text-xl transition hover:scale-105"
                    x-bind:class="icon === @js($emoji) ? 'border-terakota bg-terakota-50 ring-2 ring-terakota/30 dark:bg-terakota-900/30' : 'border-zinc-200 dark:border-zinc-700'"
                >{{ $emoji }}</button>
            @endforeach
        </div>
        <label for="icon" class="mt-3 block text-xs text-zinc-500">…atau ketik emoji lain:</label>
        <input id="icon" name="icon" type="text" x-model="icon" required maxlength="16" class="{{ $inputClass }} mt-1 w-24 text-center text-xl">
        @error('icon') <p class="mt-1 text-sm text-cabai">{{ $message }}</p> @enderror
    </fieldset>

    {{-- Pratinjau chip seperti di beranda --}}
    <div>
        <p class="mb-1.5 text-sm font-semibold">Pratinjau</p>
        <span class="inline-flex items-center gap-1.5 rounded-pill border border-terakota-200 bg-white px-4 py-2 text-sm font-medium dark:border-zinc-700 dark:bg-zinc-800">
            <span x-text="icon"></span>
            <span x-text="name || 'Nama kategori'"></span>
        </span>
    </div>

    <div class="flex items-center justify-between gap-3 border-t border-terakota-100 pt-5 dark:border-zinc-700">
        <flux:button :href="route('admin.categories.index')" variant="ghost">Batal</flux:button>
        <flux:button type="submit" variant="primary" icon="check">{{ $category->exists ? 'Simpan perubahan' : 'Tambah kategori' }}</flux:button>
    </div>
</form>
