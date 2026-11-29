<?php

use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Recipe;
use App\Models\Step;

/*
| Mode Memasak & pengatur porsi (data yang disiapkan server untuk Alpine.js).
*/

beforeEach(function (): void {
    $this->recipe = Recipe::factory()->for(Category::factory())->create(['title' => 'Opor Ayam', 'servings' => 4]);
});

it('menampilkan Mode Memasak dengan langkah berurutan dan timer', function (): void {
    // Sengaja dibuat terbalik untuk memastikan urutan mengikuti kolom "order"
    Step::factory()->for($this->recipe)->create(['order' => 2, 'instruction' => 'Masukkan santan.', 'timer_minutes' => null]);
    Step::factory()->for($this->recipe)->create(['order' => 1, 'instruction' => 'Tumis bumbu.', 'timer_minutes' => 5]);

    $this->get(route('recipes.cook', $this->recipe))
        ->assertOk()
        ->assertSee('Opor Ayam')
        ->assertSee('cookMode', false)
        ->assertViewHas('steps', [
            ['number' => 1, 'instruction' => 'Tumis bumbu.', 'timer_minutes' => 5],
            ['number' => 2, 'instruction' => 'Masukkan santan.', 'timer_minutes' => null],
        ]);
});

it('menampilkan daftar bahan di laci Mode Memasak', function (): void {
    Ingredient::factory()->for($this->recipe)->create(['name' => 'Ayam kampung', 'quantity' => 1, 'unit' => 'ekor', 'order' => 1]);
    Ingredient::factory()->for($this->recipe)->create(['name' => 'Garam', 'quantity' => null, 'unit' => null, 'order' => 2]);

    $this->get(route('recipes.cook', $this->recipe))
        ->assertViewHas('ingredients', ['1 ekor Ayam kampung', 'Garam secukupnya']);
});

it('bisa dibuka tamu tanpa login', function (): void {
    $this->get(route('recipes.cook', $this->recipe))->assertOk();
});

it('menampilkan pesan bila resep belum punya langkah', function (): void {
    $this->get(route('recipes.cook', $this->recipe))->assertSee('belum punya langkah');
});

it('mengembalikan 404 untuk Mode Memasak resep yang tidak ada', function (): void {
    $this->get('/resep/tidak-ada/masak')->assertNotFound();
});

it('menyiapkan data pengatur porsi di halaman detail', function (): void {
    Ingredient::factory()->for($this->recipe)->create(['name' => 'Beras', 'quantity' => 1.5, 'unit' => 'kg', 'order' => 1]);
    Ingredient::factory()->for($this->recipe)->create(['name' => 'Garam', 'quantity' => null, 'unit' => null, 'order' => 2]);

    $this->get(route('recipes.show', $this->recipe))
        ->assertOk()
        ->assertSee('servingScaler', false)
        ->assertSee('Atur jumlah porsi');

    expect($this->recipe->load('ingredients')->scalableIngredients())->toBe([
        ['name' => 'Beras', 'unit' => 'kg', 'quantity' => 1.5, 'label' => '1½'],
        ['name' => 'Garam', 'unit' => null, 'quantity' => null, 'label' => null],
    ]);
});
