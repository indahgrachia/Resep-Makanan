<?php

namespace App\Livewire;

use App\Models\Recipe;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Live search: hasil muncul saat mengetik (judul ATAU nama bahan).
 *
 * Pemakaian di Blade:
 *   <livewire:recipe-search />                                  (beranda)
 *   <livewire:recipe-search :initial="$filters['q']" :carry="[...]" size="md" />   (halaman daftar)
 *
 * Tekan Enter → pindah ke /resep?q=... (pencarian lengkap dengan pagination).
 *
 * @property-read Collection<int, Recipe> $results  dibuat otomatis oleh #[Computed] results()
 */
class RecipeSearch extends Component
{
    /** Teks yang sedang diketik (terhubung dengan wire:model.live). */
    public string $query = '';

    /**
     * Filter lain yang ikut dibawa saat menekan Enter (mis. kategori aktif).
     *
     * @var array<string, string>
     */
    #[Locked]
    public array $carry = [];

    /** Ukuran tampilan: "lg" (hero beranda) atau "md" (halaman daftar). */
    #[Locked]
    public string $size = 'lg';

    /**
     * @param  array<string, string|null>  $carry
     */
    public function mount(?string $initial = null, array $carry = [], string $size = 'lg'): void
    {
        $this->query = (string) $initial;
        $this->carry = array_filter($carry, fn (?string $value): bool => filled($value));
        $this->size = $size === 'md' ? 'md' : 'lg';
    }

    /**
     * Maksimal 6 resep teratas yang cocok. Dihitung ulang setiap $query berubah.
     *
     * @return Collection<int, Recipe>
     */
    #[Computed]
    public function results(): Collection
    {
        $term = trim($this->query);

        if (mb_strlen($term) < 2) {
            return new Collection;
        }

        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';

        return Recipe::query()
            ->select(['id', 'category_id', 'title', 'slug', 'image', 'cooking_time'])
            ->with([
                'category:id,name,icon',
                // Ambil 1 bahan yang cocok per resep, untuk keterangan "cocok di bahan: ..."
                'ingredients' => fn (HasMany $q) => $q->where('name', 'like', $like)->limit(1),
            ])
            ->withAvg('reviews', 'rating')
            ->search($term)
            // Hormati filter yang sedang aktif di halaman daftar (mis. kategori "Minuman")
            ->inCategory($this->carry['kategori'] ?? null)
            ->cookingTime($this->carry['waktu'] ?? null)
            ->sortBy('rating')
            ->take(6)
            ->get();
    }

    /**
     * URL halaman hasil lengkap (dipakai tombol "Lihat semua" dan saat Enter).
     */
    public function fullResultsUrl(): string
    {
        return route('recipes.index', array_filter([...$this->carry, 'q' => trim($this->query)]));
    }

    /**
     * Enter ditekan → buka halaman daftar resep dengan kata kunci ini.
     */
    public function submit(): void
    {
        $this->redirect($this->fullResultsUrl());
    }

    /**
     * Apakah judul resep sendiri sudah mengandung kata kunci?
     * (Bila tidak, berarti resep cocok karena bahannya.)
     */
    public function matchesTitle(Recipe $recipe): bool
    {
        return mb_stripos($recipe->title, trim($this->query)) !== false;
    }

    /**
     * Hasil pencarian dikirim ke view dari sini (bukan di-query dari Blade).
     */
    public function render(): View
    {
        return view('livewire.recipe-search', [
            'results' => $this->results,
        ]);
    }
}
