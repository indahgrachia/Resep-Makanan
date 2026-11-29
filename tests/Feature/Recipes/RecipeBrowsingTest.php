<?php

use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Recipe;
use App\Models\Review;
use App\Models\Step;
use App\Models\User;

/*
| Test Tahap 4: halaman daftar resep (filter, cari, urut, pagination) & detail resep.
*/

beforeEach(function (): void {
    $this->soup = Category::factory()->create(['name' => 'Sup & Soto']);
    $this->drink = Category::factory()->create(['name' => 'Minuman']);
});

it('menampilkan daftar resep dengan pagination 12 per halaman', function (): void {
    Recipe::factory()->count(13)->for($this->soup)->create();

    $this->get(route('recipes.index'))
        ->assertOk()
        ->assertViewHas('recipes', fn ($recipes) => $recipes->count() === 12 && $recipes->total() === 13);

    $this->get(route('recipes.index', ['page' => 2]))
        ->assertOk()
        ->assertViewHas('recipes', fn ($recipes) => $recipes->count() === 1);
});

it('memfilter resep berdasarkan kategori', function (): void {
    Recipe::factory()->for($this->soup)->create(['title' => 'Soto Betawi']);
    Recipe::factory()->for($this->drink)->create(['title' => 'Es Cendol']);

    $this->get(route('recipes.index', ['kategori' => $this->drink->slug]))
        ->assertOk()
        ->assertSee('Es Cendol')
        ->assertDontSee('Soto Betawi');
});

it('memfilter resep berdasarkan waktu masak', function (): void {
    Recipe::factory()->for($this->soup)->create(['title' => 'Sup Kilat', 'cooking_time' => 15]);
    Recipe::factory()->for($this->soup)->create(['title' => 'Sop Buntut Lama', 'cooking_time' => 150]);

    $this->get(route('recipes.index', ['waktu' => '15']))
        ->assertSee('Sup Kilat')
        ->assertDontSee('Sop Buntut Lama');

    $this->get(route('recipes.index', ['waktu' => 'lama']))
        ->assertSee('Sop Buntut Lama')
        ->assertDontSee('Sup Kilat');
});

it('mencari resep berdasarkan judul atau nama bahan', function (): void {
    $rendang = Recipe::factory()->for($this->soup)->create(['title' => 'Rendang Padang']);
    Ingredient::factory()->for($rendang)->create(['name' => 'Santan kental']);
    Recipe::factory()->for($this->soup)->create(['title' => 'Sayur Bening']);

    // cari lewat judul
    $this->get(route('recipes.index', ['q' => 'rendang']))
        ->assertSee('Rendang Padang')
        ->assertDontSee('Sayur Bening');

    // cari lewat nama bahan
    $this->get(route('recipes.index', ['q' => 'santan']))
        ->assertSee('Rendang Padang')
        ->assertDontSee('Sayur Bening');
});

it('mengurutkan resep berdasarkan rating tertinggi', function (): void {
    $average = Recipe::factory()->for($this->soup)->create(['title' => 'Resep Biasa']);
    $best = Recipe::factory()->for($this->soup)->create(['title' => 'Resep Juara']);
    Review::factory()->for($average)->create(['rating' => 3]);
    Review::factory()->for($best)->create(['rating' => 5]);

    $this->get(route('recipes.index', ['urut' => 'rating']))
        ->assertOk()
        ->assertSeeInOrder(['Resep Juara', 'Resep Biasa']);
});

it('menolak nilai filter yang tidak dikenal', function (): void {
    $this->get(route('recipes.index', ['waktu' => '999']))
        ->assertSessionHasErrors('waktu');
});

it('menampilkan detail resep lengkap dengan bahan, langkah, dan ulasan', function (): void {
    $recipe = Recipe::factory()->for($this->soup)->create(['title' => 'Soto Ayam Lamongan', 'servings' => 4]);
    Ingredient::factory()->for($recipe)->create(['name' => 'Ayam kampung', 'quantity' => 1.5, 'unit' => 'kg', 'order' => 1]);
    Step::factory()->for($recipe)->create(['instruction' => 'Rebus ayam hingga empuk.', 'timer_minutes' => 25, 'order' => 1]);
    Review::factory()->for($recipe)->for(User::factory()->create(['name' => 'Budi Santoso']))->create(['rating' => 4, 'comment' => 'Kuahnya segar!']);

    $this->get('/resep/soto-ayam-lamongan')
        ->assertOk()
        ->assertSee('Soto Ayam Lamongan')
        ->assertSee('1½ kg')
        ->assertSee('Ayam kampung')
        ->assertSee('Rebus ayam hingga empuk.')
        ->assertSee('25 menit')
        ->assertSee('Budi Santoso')
        ->assertSee('Kuahnya segar!')
        ->assertViewHas('ratingBreakdown', fn (array $breakdown) => $breakdown[4] === 1 && $breakdown[5] === 0);
});

it('menampilkan 404 untuk slug yang tidak ada', function (): void {
    $this->get('/resep/tidak-ada-resep-ini')->assertNotFound();
});

it('menampilkan resep serupa dari kategori yang sama tanpa resep itu sendiri', function (): void {
    $recipe = Recipe::factory()->for($this->soup)->create(['title' => 'Soto Utama']);
    Recipe::factory()->for($this->soup)->create(['title' => 'Soto Kerabat']);
    Recipe::factory()->for($this->drink)->create(['title' => 'Es Teh Tetangga']);

    $this->get(route('recipes.show', $recipe))
        ->assertViewHas('relatedRecipes', fn ($related) => $related->pluck('title')->all() === ['Soto Kerabat']);
});

it('meng-escape judul resep agar aman dari XSS', function (): void {
    $recipe = Recipe::factory()->for($this->soup)->create(['title' => '<script>alert("x")</script> Soto\'s']);

    $this->actingAs($recipe->user)
        ->get(route('recipes.show', $recipe))
        ->assertOk()
        ->assertDontSee('<script>alert("x")</script>', false);
});
