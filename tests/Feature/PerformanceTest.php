<?php

use App\Models\Category;
use App\Models\Recipe;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\LazyLoadingViolationException;
use Illuminate\Support\Facades\DB;

/*
| Performa: mencegah N+1 query.
| Cara uji: hitung jumlah query untuk sedikit data, tambah datanya, lalu hitung lagi.
| Bila eager loading benar, jumlah query TIDAK ikut bertambah.
*/

/**
 * Jumlah query database yang dijalankan selama $callback.
 */
function countQueries(Closure $callback): int
{
    DB::flushQueryLog();
    DB::enableQueryLog();
    $callback();
    $count = count(DB::getQueryLog());
    DB::disableQueryLog();

    return $count;
}

/**
 * Buat resep lengkap: bahan, langkah, ulasan dari user berbeda, dan favorit.
 */
function seedRecipes(Category $category, int $count): void
{
    Recipe::factory()
        ->count($count)
        ->for($category)
        ->complete(ingredients: 3, steps: 2)
        ->has(Review::factory()->count(2))
        ->hasAttached(User::factory()->count(2), [], 'favoritedBy')
        ->create();
}

beforeEach(function (): void {
    $this->category = Category::factory()->create();
    $this->user = User::factory()->create();
});

it('memakai jumlah query yang sama di halaman daftar resep, berapa pun jumlah resepnya', function (): void {
    seedRecipes($this->category, 2);
    $few = countQueries(fn () => $this->actingAs($this->user)->get(route('recipes.index'))->assertOk());

    seedRecipes($this->category, 10);
    $many = countQueries(fn () => $this->actingAs($this->user)->get(route('recipes.index'))->assertOk());

    expect($many)->toBe($few);
});

it('memakai jumlah query yang sama di beranda, berapa pun jumlah resepnya', function (): void {
    seedRecipes($this->category, 2);
    $few = countQueries(fn () => $this->get(route('home'))->assertOk());

    seedRecipes($this->category, 8);
    $many = countQueries(fn () => $this->get(route('home'))->assertOk());

    expect($many)->toBe($few);
});

it('memakai jumlah query yang sama di halaman detail, berapa pun jumlah ulasannya', function (): void {
    $recipe = Recipe::factory()->for($this->category)->complete()->create();
    Review::factory()->count(1)->for($recipe)->create();
    $few = countQueries(fn () => $this->get(route('recipes.show', $recipe))->assertOk());

    Review::factory()->count(10)->for($recipe)->create();
    $many = countQueries(fn () => $this->get(route('recipes.show', $recipe))->assertOk());

    expect($many)->toBe($few);
});

it('memakai jumlah query yang sama di halaman Favorit Saya', function (): void {
    $user = $this->user;
    Recipe::factory()->count(2)->for($this->category)->create()->each(fn (Recipe $r) => $user->toggleFavorite($r));
    $few = countQueries(fn () => $this->actingAs($user)->get(route('favorites.index'))->assertOk());

    Recipe::factory()->count(8)->for($this->category)->create()->each(fn (Recipe $r) => $user->toggleFavorite($r));
    $many = countQueries(fn () => $this->actingAs($user)->get(route('favorites.index'))->assertOk());

    expect($many)->toBe($few);
});

it('mengaktifkan Model::preventLazyLoading() di luar production', function (): void {
    Recipe::factory()->count(2)->for($this->category)->create();

    $recipes = Recipe::query()->get();

    expect(fn () => $recipes->first()->category)->toThrow(LazyLoadingViolationException::class);
});
