<?php

use App\Models\Category;
use App\Models\Recipe;
use App\Models\User;

/*
| Layout, komponen Blade, beranda, "Resep Saya", dan URL berbahasa Indonesia.
*/

beforeEach(function (): void {
    $this->category = Category::factory()->create(['name' => 'Sup & Soto', 'icon' => '🍲']);
});

it('menampilkan beranda dengan hero, chip kategori, dan kartu resep untuk tamu', function (): void {
    Recipe::factory()->count(3)->for($this->category)->complete()->create();

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Mau masak apa')
        ->assertSee('Sup &amp; Soto', false)
        ->assertSee(route('recipes.index', ['kategori' => 'sup-soto']), false)
        ->assertSee('Paling disukai')
        ->assertSee('Baru keluar dari dapur')
        ->assertSee('Masuk untuk menyimpan favorit'); // tombol hati versi tamu
});

it('menampilkan tombol favorit interaktif dan "Tulis Resep" untuk user yang login', function (): void {
    Recipe::factory()->for($this->category)->create();

    $this->actingAs(User::factory()->create())
        ->get(route('home'))
        ->assertOk()
        ->assertSee('favoriteButton', false)
        ->assertSee('Tulis Resep');
});

it('menampilkan menu Admin hanya untuk admin', function (): void {
    $this->actingAs(User::factory()->create())->get(route('home'))->assertDontSee('Panel Admin');
    $this->actingAs(User::factory()->admin()->create())->get(route('home'))->assertSee('Panel Admin');
});

it('menampilkan toast dari flash session', function (): void {
    $this->withSession(['toast' => ['type' => 'success', 'message' => 'Halo dari toast!']])
        ->get(route('home'))
        ->assertSee('Halo dari toast!');
});

it('menampilkan halaman Resep Saya hanya berisi resep milik sendiri', function (): void {
    $user = User::factory()->create();
    Recipe::factory()->for($user)->for($this->category)->create(['title' => 'Soto Milikku']);
    Recipe::factory()->for($this->category)->create(['title' => 'Soto Orang Lain']);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Soto Milikku')
        ->assertDontSee('Soto Orang Lain');
});

it('memakai URL berbahasa Indonesia dan slug untuk resource resep', function (): void {
    $recipe = Recipe::factory()->for($this->category)->create(['title' => 'Nasi Goreng']);

    expect(route('recipes.index', absolute: false))->toBe('/resep')
        ->and(route('recipes.create', absolute: false))->toBe('/resep/buat')
        ->and(route('recipes.show', $recipe, absolute: false))->toBe('/resep/nasi-goreng')
        ->and(route('recipes.edit', $recipe, absolute: false))->toBe('/resep/nasi-goreng/ubah')
        ->and(route('recipes.cook', $recipe, absolute: false))->toBe('/resep/nasi-goreng/masak')
        ->and(route('admin.categories.create', absolute: false))->toBe('/admin/kategori/buat');
});

it('tidak menganggap "buat" sebagai slug resep', function (): void {
    // Resep berjudul "Buat" tetap tidak bisa menimpa route /resep/buat
    Recipe::factory()->for($this->category)->create(['title' => 'Buat']);

    $this->actingAs(User::factory()->create())
        ->get('/resep/buat')
        ->assertOk()
        ->assertSee('Bagikan resep andalanmu');
});

it('mengarahkan admin ke kategori saat membuka /admin', function (): void {
    $this->actingAs(User::factory()->admin()->create())
        ->get('/admin')
        ->assertRedirect('/admin/kategori');
});
