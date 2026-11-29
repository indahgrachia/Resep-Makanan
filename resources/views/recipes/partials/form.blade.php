{{--
    Form resep bertahap (dipakai create.blade.php & edit.blade.php).
    Variabel: $recipe, $state, $categories, $difficulties, $action, $method ('POST' / 'PUT')

    Semua isian berada di SATU form. Alpine.js (recipeForm di resources/js/app.js) hanya
    menampilkan/menyembunyikan panel, jadi data tidak hilang saat berpindah langkah.
--}}
@php
    // Bila validasi server gagal, langsung buka langkah yang bermasalah.
    $initialStep = match (true) {
        $errors->hasAny(['title', 'category_id', 'description', 'cooking_time', 'servings', 'difficulty', 'image']) => 1,
        $errors->has('ingredients') || $errors->has('ingredients.*') => 2,
        $errors->has('steps') || $errors->has('steps.*') => 3,
        default => 1,
    };

    $stepLabels = [1 => 'Info', 2 => 'Bahan', 3 => 'Langkah', 4 => 'Pratinjau'];
    $inputClass = 'w-full rounded-xl border border-zinc-200 bg-white px-4 py-2.5 text-sm focus:border-terakota focus:outline-none focus:ring-2 focus:ring-terakota/30 dark:border-zinc-700 dark:bg-zinc-900';
    $labelClass = 'mb-1.5 block text-sm font-semibold';
@endphp

<form
    method="POST"
    action="{{ $action }}"
    enctype="multipart/form-data"
    novalidate
    x-data="recipeForm({
        state: @js($state),
        categories: @js($categories),
        difficulties: @js($difficulties),
        initialStep: {{ $initialStep }},
    })"
    x-on:submit="submit($event)"
    class="scroll-mt-24"
>
    @csrf
    @if ($method === 'PUT')
        @method('PUT')
    @endif

    {{-- ========================= STEPPER ========================= --}}
    <ol class="mb-8 grid grid-cols-4 gap-2" aria-label="Tahapan form">
        @foreach ($stepLabels as $number => $label)
            <li>
                <button
                    type="button"
                    x-on:click="goTo({{ $number }})"
                    x-bind:disabled="{{ $number }} > furthest"
                    x-bind:aria-current="step === {{ $number }} ? 'step' : null"
                    class="group flex w-full flex-col items-center gap-2 disabled:cursor-not-allowed"
                >
                    <span
                        class="h-1.5 w-full rounded-full transition"
                        x-bind:class="step >= {{ $number }} ? 'bg-terakota' : 'bg-terakota-100 dark:bg-zinc-700'"
                    ></span>
                    <span class="flex items-center gap-1.5 text-xs font-semibold sm:text-sm" x-bind:class="step === {{ $number }} ? 'text-terakota dark:text-terakota-400' : 'text-zinc-500'">
                        <span
                            class="flex size-6 items-center justify-center rounded-full text-xs"
                            x-bind:class="step > {{ $number }} ? 'bg-pandan text-white' : (step === {{ $number }} ? 'bg-terakota text-white' : 'bg-zinc-200 text-zinc-600 dark:bg-zinc-700 dark:text-zinc-300')"
                            x-text="step > {{ $number }} ? '✓' : '{{ $number }}'"
                        ></span>
                        <span class="max-sm:sr-only">{{ $label }}</span>
                    </span>
                </button>
            </li>
        @endforeach
    </ol>

    {{-- Ringkasan error dari server --}}
    @if ($errors->any())
        <div class="mb-6 rounded-xl border border-cabai/30 bg-cabai-soft p-4 text-sm text-red-800 dark:bg-cabai/15 dark:text-red-200" role="alert">
            <p class="font-semibold">Ada {{ $errors->count() }} isian yang perlu diperbaiki:</p>
            <ul class="mt-1 list-inside list-disc">
                @foreach (collect($errors->all())->unique() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="surface p-5 shadow-card sm:p-8">
        {{-- ===================== LANGKAH 1: INFO ===================== --}}
        <section x-ref="panel1" x-show="step === 1" aria-labelledby="panel-info" class="space-y-5">
            <h2 id="panel-info" class="text-2xl font-semibold">Ceritakan resepmu</h2>

            <div>
                <label for="title" class="{{ $labelClass }}">Judul resep</label>
                <input id="title" name="title" type="text" x-model="title" required minlength="3" maxlength="120" placeholder="mis. Soto Ayam Lamongan" class="{{ $inputClass }}">
                @error('title') <p class="mt-1 text-sm text-cabai">{{ $message }}</p> @enderror
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="category_id" class="{{ $labelClass }}">Kategori</label>
                    <select id="category_id" name="category_id" x-model="category_id" required class="{{ $inputClass }}">
                        <option value="">Pilih kategori…</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->icon }} {{ $category->name }}</option>
                        @endforeach
                    </select>
                    @error('category_id') <p class="mt-1 text-sm text-cabai">{{ $message }}</p> @enderror
                </div>

                <fieldset>
                    <legend class="{{ $labelClass }}">Tingkat kesulitan</legend>
                    <div class="grid grid-cols-3 gap-2">
                        @foreach ($difficulties as $value => $label)
                            <label class="cursor-pointer">
                                <input type="radio" name="difficulty" value="{{ $value }}" x-model="difficulty" required class="peer sr-only">
                                <span class="block rounded-xl border border-zinc-200 px-3 py-2.5 text-center text-sm font-medium transition peer-checked:border-terakota peer-checked:bg-terakota-50 peer-checked:text-terakota peer-focus-visible:ring-2 peer-focus-visible:ring-terakota/40 dark:border-zinc-700 dark:peer-checked:bg-terakota-900/30 dark:peer-checked:text-terakota-300">
                                    {{ $label }}
                                </span>
                            </label>
                        @endforeach
                    </div>
                    @error('difficulty') <p class="mt-1 text-sm text-cabai">{{ $message }}</p> @enderror
                </fieldset>
            </div>

            <div class="grid grid-cols-2 gap-5">
                <div>
                    <label for="cooking_time" class="{{ $labelClass }}">Waktu masak <span class="font-normal text-zinc-500">(menit)</span></label>
                    <input id="cooking_time" name="cooking_time" type="number" inputmode="numeric" x-model.number="cooking_time" required min="1" max="1440" class="{{ $inputClass }}">
                    @error('cooking_time') <p class="mt-1 text-sm text-cabai">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="servings" class="{{ $labelClass }}">Porsi <span class="font-normal text-zinc-500">(orang)</span></label>
                    <input id="servings" name="servings" type="number" inputmode="numeric" x-model.number="servings" required min="1" max="50" class="{{ $inputClass }}">
                    @error('servings') <p class="mt-1 text-sm text-cabai">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label for="description" class="{{ $labelClass }}">Deskripsi singkat</label>
                <textarea id="description" name="description" x-model="description" required minlength="10" maxlength="2000" rows="4" placeholder="Apa yang membuat resep ini istimewa?" class="{{ $inputClass }}"></textarea>
                <p class="mt-1 text-right text-xs text-zinc-500" x-text="`${description.length}/2000`"></p>
                @error('description') <p class="mt-1 text-sm text-cabai">{{ $message }}</p> @enderror
            </div>

            {{-- Foto + pratinjau --}}
            <div>
                <span class="{{ $labelClass }}">Foto masakan <span class="font-normal text-zinc-500">(opsional, JPG/PNG/WEBP, maks. 2 MB)</span></span>

                <div class="flex flex-col gap-4 sm:flex-row sm:items-start">
                    <div class="relative aspect-[4/3] w-full overflow-hidden rounded-xl border-2 border-dashed border-terakota-200 bg-krem sm:w-64 dark:border-zinc-700 dark:bg-zinc-900">
                        <template x-if="imagePreview">
                            <img x-bind:src="imagePreview" alt="Pratinjau foto" class="size-full object-cover">
                        </template>
                        <div x-show="! imagePreview" class="flex size-full flex-col items-center justify-center gap-1 text-sm text-zinc-500">
                            <flux:icon.photo class="size-8" />
                            Belum ada foto
                        </div>
                    </div>

                    <div class="flex flex-col gap-2">
                        <label for="image" class="inline-flex cursor-pointer items-center gap-2 rounded-xl border border-terakota bg-white px-4 py-2 text-sm font-semibold text-terakota hover:bg-terakota-50 dark:bg-zinc-800 dark:text-terakota-300">
                            <flux:icon.arrow-up-tray variant="mini" />
                            <span x-text="imagePreview ? 'Ganti foto' : 'Pilih foto'"></span>
                        </label>
                        <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp" x-ref="imageInput" x-on:change="previewImage($event)" class="sr-only">

                        <button type="button" x-show="imagePreview" x-on:click="clearImage()" class="text-left text-sm font-medium text-cabai hover:underline">
                            Hapus foto
                        </button>
                        <input type="hidden" name="remove_image" x-bind:value="removeImage ? 1 : 0">

                        <p x-show="imageError" x-text="imageError" class="text-sm text-cabai" role="alert"></p>
                        @error('image') <p class="text-sm text-cabai">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>
        </section>

        {{-- ===================== LANGKAH 2: BAHAN ===================== --}}
        <section x-ref="panel2" x-show="step === 2" x-cloak aria-labelledby="panel-bahan" class="space-y-5">
            <div>
                <h2 id="panel-bahan" class="text-2xl font-semibold">Bahan-bahan</h2>
                <p class="text-sm text-zinc-600 dark:text-zinc-400">
                    Isi takaran untuk <strong x-text="servings"></strong> porsi. Kosongkan takaran untuk bahan “secukupnya”. Desimal boleh pakai koma (1,5).
                </p>
            </div>

            @if ($errors->has('ingredients') || $errors->has('ingredients.*'))
                <p class="text-sm text-cabai">{{ $errors->first('ingredients') ?: $errors->first('ingredients.*') }}</p>
            @endif

            <ul x-ref="ingredientList" class="space-y-3">
                <template x-for="(ingredient, index) in ingredients" :key="ingredient.key">
                    <li class="grid grid-cols-[1fr_auto] gap-2 rounded-xl bg-krem/70 p-3 sm:grid-cols-[6rem_7rem_1fr_auto] dark:bg-zinc-900/60">
                        <label class="max-sm:col-span-2">
                            <span class="sr-only" x-text="`Takaran bahan ${index + 1}`"></span>
                            <input type="text" inputmode="decimal" x-bind:name="`ingredients[${index}][quantity]`" x-model="ingredient.quantity" pattern="[0-9]+([.,][0-9]{1,2})?" title="Angka, mis. 2 atau 1,5" placeholder="Takaran" class="{{ $inputClass }}">
                        </label>
                        <label class="max-sm:col-span-2">
                            <span class="sr-only" x-text="`Satuan bahan ${index + 1}`"></span>
                            <input type="text" x-bind:name="`ingredients[${index}][unit]`" x-model="ingredient.unit" maxlength="30" list="unit-suggestions" placeholder="Satuan" class="{{ $inputClass }}">
                        </label>
                        <label>
                            <span class="sr-only" x-text="`Nama bahan ${index + 1}`"></span>
                            <input type="text" x-bind:name="`ingredients[${index}][name]`" x-model="ingredient.name" required maxlength="100" placeholder="Nama bahan, mis. bawang merah" class="{{ $inputClass }}">
                        </label>
                        <div class="flex items-center gap-0.5">
                            <button type="button" x-on:click="move(ingredients, index, -1)" x-bind:disabled="index === 0" class="rounded-lg p-2 text-zinc-500 hover:bg-white disabled:opacity-30 dark:hover:bg-zinc-800" aria-label="Pindah ke atas"><flux:icon.chevron-up variant="mini" /></button>
                            <button type="button" x-on:click="move(ingredients, index, 1)" x-bind:disabled="index === ingredients.length - 1" class="rounded-lg p-2 text-zinc-500 hover:bg-white disabled:opacity-30 dark:hover:bg-zinc-800" aria-label="Pindah ke bawah"><flux:icon.chevron-down variant="mini" /></button>
                            <button type="button" x-on:click="removeIngredient(index)" x-bind:disabled="ingredients.length === 1" class="rounded-lg p-2 text-cabai hover:bg-cabai-soft disabled:opacity-30 dark:hover:bg-cabai/20" aria-label="Hapus bahan"><flux:icon.trash variant="mini" /></button>
                        </div>
                    </li>
                </template>
            </ul>

            <datalist id="unit-suggestions">
                @foreach (['gram', 'kg', 'ml', 'liter', 'sdm', 'sdt', 'butir', 'siung', 'buah', 'lembar', 'batang', 'ikat', 'cm', 'gelas', 'piring'] as $unit)
                    <option value="{{ $unit }}"></option>
                @endforeach
            </datalist>

            <flux:button type="button" icon="plus" x-on:click="addIngredient()">Tambah bahan</flux:button>
        </section>

        {{-- ===================== LANGKAH 3: LANGKAH ===================== --}}
        <section x-ref="panel3" x-show="step === 3" x-cloak aria-labelledby="panel-langkah" class="space-y-5">
            <div>
                <h2 id="panel-langkah" class="text-2xl font-semibold">Langkah memasak</h2>
                <p class="text-sm text-zinc-600 dark:text-zinc-400">Satu langkah = satu layar di Mode Memasak. Isi timer bila langkah perlu ditunggu.</p>
            </div>

            @if ($errors->has('steps') || $errors->has('steps.*'))
                <p class="text-sm text-cabai">{{ $errors->first('steps') ?: $errors->first('steps.*') }}</p>
            @endif

            <ol x-ref="stepList" class="space-y-4">
                <template x-for="(row, index) in steps" :key="row.key">
                    <li class="flex gap-3 rounded-xl bg-krem/70 p-3 dark:bg-zinc-900/60">
                        <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-terakota font-display font-semibold text-white" x-text="index + 1"></span>
                        <div class="flex-1 space-y-2">
                            <label class="block">
                                <span class="sr-only" x-text="`Instruksi langkah ${index + 1}`"></span>
                                <textarea x-bind:name="`steps[${index}][instruction]`" x-model="row.instruction" required maxlength="2000" rows="2" placeholder="mis. Tumis bumbu halus hingga harum." class="{{ $inputClass }}"></textarea>
                            </label>
                            <label class="flex items-center gap-2 text-sm text-zinc-600 dark:text-zinc-400">
                                <flux:icon.clock variant="mini" />
                                Timer
                                <input type="number" inputmode="numeric" x-bind:name="`steps[${index}][timer_minutes]`" x-model="row.timer_minutes" min="1" max="600" placeholder="—" class="w-20 rounded-lg border border-zinc-200 bg-white px-2 py-1 text-sm dark:border-zinc-700 dark:bg-zinc-900">
                                menit <span class="text-xs">(opsional)</span>
                            </label>
                        </div>
                        <div class="flex flex-col gap-0.5">
                            <button type="button" x-on:click="move(steps, index, -1)" x-bind:disabled="index === 0" class="rounded-lg p-2 text-zinc-500 hover:bg-white disabled:opacity-30 dark:hover:bg-zinc-800" aria-label="Pindah ke atas"><flux:icon.chevron-up variant="mini" /></button>
                            <button type="button" x-on:click="move(steps, index, 1)" x-bind:disabled="index === steps.length - 1" class="rounded-lg p-2 text-zinc-500 hover:bg-white disabled:opacity-30 dark:hover:bg-zinc-800" aria-label="Pindah ke bawah"><flux:icon.chevron-down variant="mini" /></button>
                            <button type="button" x-on:click="removeStep(index)" x-bind:disabled="steps.length === 1" class="rounded-lg p-2 text-cabai hover:bg-cabai-soft disabled:opacity-30 dark:hover:bg-cabai/20" aria-label="Hapus langkah"><flux:icon.trash variant="mini" /></button>
                        </div>
                    </li>
                </template>
            </ol>

            <flux:button type="button" icon="plus" x-on:click="addStep()">Tambah langkah</flux:button>
        </section>

        {{-- ===================== LANGKAH 4: PRATINJAU ===================== --}}
        <section x-show="step === 4" x-cloak aria-labelledby="panel-pratinjau" class="space-y-6">
            <div>
                <h2 id="panel-pratinjau" class="text-2xl font-semibold">Pratinjau</h2>
                <p class="text-sm text-zinc-600 dark:text-zinc-400">Begini resepmu akan terlihat. Klik nomor tahap di atas untuk mengubah.</p>
            </div>

            <div class="grid gap-6 md:grid-cols-5">
                <div class="overflow-hidden rounded-xl bg-terakota-100 md:col-span-2 dark:bg-zinc-800">
                    <img x-bind:src="imagePreview || @js(asset('images/recipe-placeholder.svg'))" alt="Pratinjau foto" class="aspect-[4/3] w-full object-cover">
                </div>
                <div class="space-y-3 md:col-span-3">
                    <p class="text-xs font-semibold text-terakota dark:text-terakota-400" x-text="categoryLabel"></p>
                    <h3 class="text-2xl font-semibold" x-text="title || 'Judul resep'"></h3>
                    <p class="whitespace-pre-line text-sm text-zinc-700 dark:text-zinc-300" x-text="description"></p>
                    <div class="flex flex-wrap gap-2 text-sm">
                        <span class="rounded-pill bg-krem px-3 py-1 dark:bg-zinc-900">⏱ <span x-text="durationLabel()"></span></span>
                        <span class="rounded-pill bg-krem px-3 py-1 dark:bg-zinc-900">🍽 <span x-text="servings"></span> porsi</span>
                        <span class="rounded-pill bg-krem px-3 py-1 dark:bg-zinc-900" x-text="difficultyLabel()"></span>
                    </div>
                </div>
            </div>

            <div class="grid gap-6 md:grid-cols-5">
                <div class="md:col-span-2">
                    <h4 class="font-display text-lg font-semibold">Bahan (<span x-text="filledIngredients.length"></span>)</h4>
                    <ul class="mt-2 space-y-1 text-sm">
                        <template x-for="row in filledIngredients" :key="row.key">
                            <li class="flex gap-2"><span class="text-terakota">•</span><span x-text="ingredientLabel(row)"></span></li>
                        </template>
                    </ul>
                </div>
                <div class="md:col-span-3">
                    <h4 class="font-display text-lg font-semibold">Langkah (<span x-text="filledSteps.length"></span>)</h4>
                    <ol class="mt-2 space-y-2 text-sm">
                        <template x-for="(row, index) in filledSteps" :key="row.key">
                            <li class="flex gap-2">
                                <span class="font-semibold text-terakota" x-text="`${index + 1}.`"></span>
                                <span>
                                    <span x-text="row.instruction"></span>
                                    <span x-show="row.timer_minutes" class="ms-1 rounded-pill bg-kunyit-soft px-2 text-xs text-amber-800" x-text="`⏱ ${row.timer_minutes} menit`"></span>
                                </span>
                            </li>
                        </template>
                    </ol>
                </div>
            </div>
        </section>

        {{-- ========================= NAVIGASI ========================= --}}
        <div class="mt-8 flex items-center justify-between gap-3 border-t border-terakota-100 pt-5 dark:border-zinc-700">
            <flux:button type="button" variant="ghost" icon="arrow-left" x-on:click="prev()" x-show="step > 1">Kembali</flux:button>
            <span x-show="step === 1"></span>

            <flux:button type="button" variant="primary" icon:trailing="arrow-right" x-on:click="next()" x-show="step < 4">Lanjut</flux:button>
            <flux:button type="submit" variant="primary" icon="check" x-show="step === 4" x-bind:disabled="submitting">
                <span x-text="submitting ? 'Menyimpan…' : @js($recipe->exists ? 'Simpan perubahan' : 'Terbitkan resep')"></span>
            </flux:button>
        </div>
    </div>
</form>
