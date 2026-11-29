<?php

use App\Livewire\RecipeSearch;
use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Recipe;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

/*
| Pencarian: scope Recipe::search() (judul ATAU bahan), halaman /resep?q=, dan live search Livewire.
*/

beforeEach(function (): void {
    $this->category = Category::factory()->create(['name' => 'Makanan Utama', 'icon' => '🍛']);

    $this->rendang = Recipe::factory()->for($this->category)->create(['title' => 'Rendang Daging']);
    Ingredient::factory()->for($this->rendang)->create(['name' => 'Santan kental']);

    $this->ayam = Recipe::factory()->for($this->category)->create(['title' => 'Ayam Goreng Kremes']);
    Ingredient::factory()->for($this->ayam)->create(['name' => 'Tepung beras']);
});

// ---------------------------------------------------------------------
// Scope Recipe::search()
// ---------------------------------------------------------------------

it('mencari berdasarkan judul atau nama bahan', function (string $keyword, array $expected): void {
    expect(Recipe::query()->search($keyword)->orderBy('title')->pluck('title')->all())->toBe($expected);
})->with([
    'judul' => ['rendang', ['Rendang Daging']],
    'bahan' => ['santan', ['Rendang Daging']],
    'huruf besar-kecil' => ['AYAM', ['Ayam Goreng Kremes']],
    'sebagian kata' => ['krem', ['Ayam Goreng Kremes']],
    'bahan lain' => ['tepung', ['Ayam Goreng Kremes']],
    'tidak ada' => ['durian', []],
]);

it('mengabaikan kata kunci kosong (semua resep tampil)', function (): void {
    expect(Recipe::query()->search('   ')->count())->toBe(2)
        ->and(Recipe::query()->search(null)->count())->toBe(2);
});

it('memperlakukan % dan _ sebagai huruf biasa, bukan wildcard', function (): void {
    expect(Recipe::query()->search('%')->count())->toBe(0)
        ->and(Recipe::query()->search('_')->count())->toBe(0);
});

it('tidak menampilkan resep yang sama dua kali meski banyak bahannya cocok', function (): void {
    Ingredient::factory()->for($this->rendang)->create(['name' => 'Santan encer']);

    expect(Recipe::query()->search('santan')->count())->toBe(1);
});

// ---------------------------------------------------------------------
// Halaman /resep?q=
// ---------------------------------------------------------------------

it('menampilkan hasil pencarian di halaman daftar resep', function (): void {
    $this->get(route('recipes.index', ['q' => 'santan']))
        ->assertOk()
        ->assertSee('Hasil untuk “santan”', false)
        ->assertSee('Rendang Daging')
        ->assertDontSee('Ayam Goreng Kremes');
});

it('menggabungkan pencarian dengan filter kategori', function (): void {
    $drink = Category::factory()->create(['name' => 'Minuman']);
    Recipe::factory()->for($drink)->create(['title' => 'Es Santan Gula Merah']);

    $this->get(route('recipes.index', ['q' => 'santan', 'kategori' => $drink->slug]))
        ->assertSee('Es Santan Gula Merah')
        ->assertDontSee('Rendang Daging');
});

it('menampilkan pesan ramah bila hasil pencarian kosong', function (): void {
    $this->get(route('recipes.index', ['q' => 'durian']))
        ->assertOk()
        ->assertSee('Resepnya belum ketemu');
});

it('menolak kata kunci lebih dari 100 karakter', function (): void {
    $this->get(route('recipes.index', ['q' => str_repeat('a', 101)]))
        ->assertSessionHasErrors('q');
});

// ---------------------------------------------------------------------
// Live search (Livewire)
// ---------------------------------------------------------------------

it('menampilkan hasil live search saat mengetik', function (): void {
    Livewire::test(RecipeSearch::class)
        ->set('query', 'santan')
        ->assertSee('Rendang Daging')
        ->assertSee('cocok di bahan')
        ->assertDontSee('Ayam Goreng Kremes')
        ->set('query', 'ayam')
        ->assertSee('Ayam Goreng Kremes')
        ->assertDontSee('cocok di bahan') // cocok lewat judul, bukan bahan
        ->assertDontSee('Rendang Daging');
});

it('belum mencari bila kata kunci kurang dari 2 huruf', function (): void {
    Livewire::test(RecipeSearch::class)
        ->set('query', 'r')
        ->assertDontSee('Rendang Daging');
});

it('membatasi hasil live search maksimal 6 resep', function (): void {
    Recipe::factory()->count(8)->for($this->category)->create(['title' => 'Sate Ayam']);

    Livewire::test(RecipeSearch::class)
        ->set('query', 'sate')
        ->assertViewHas('results', fn ($results) => $results->count() === 6);
});

it('menampilkan pesan bila live search tidak menemukan apa pun', function (): void {
    Livewire::test(RecipeSearch::class)
        ->set('query', 'durian')
        ->assertSee('Tidak ada resep untuk');
});

it('mengarahkan ke halaman hasil lengkap saat Enter, membawa filter lain', function (): void {
    Livewire::test(RecipeSearch::class, ['carry' => ['kategori' => 'sup-soto', 'waktu' => null]])
        ->set('query', 'soto')
        ->call('submit')
        ->assertRedirect(route('recipes.index', ['kategori' => 'sup-soto', 'q' => 'soto']));
});

it('tidak mengizinkan browser mengubah filter yang dibawa (#[Locked])', function (): void {
    Livewire::test(RecipeSearch::class, ['carry' => ['kategori' => 'sup-soto']])
        ->set('carry', ['kategori' => 'diretas']);
})->throws(CannotUpdateLockedPropertyException::class);

it('memasang komponen live search di beranda dan halaman daftar', function (): void {
    $this->get(route('home'))->assertSeeLivewire(RecipeSearch::class);
    $this->get(route('recipes.index'))->assertSeeLivewire(RecipeSearch::class);
});

it('menghormati filter kategori yang sedang aktif pada hasil live search', function (): void {
    $drink = Category::factory()->create(['name' => 'Minuman']);
    Recipe::factory()->for($drink)->create(['title' => 'Es Santan Gula Merah']);

    Livewire::test(RecipeSearch::class, ['carry' => ['kategori' => $drink->slug]])
        ->set('query', 'santan')
        ->assertSee('Es Santan Gula Merah')
        ->assertDontSee('Rendang Daging');
});
