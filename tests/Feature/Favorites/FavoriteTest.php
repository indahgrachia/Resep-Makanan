<?php

use App\Models\Category;
use App\Models\Recipe;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/*
| Favorit: toggle tanpa reload (JSON), halaman "Favorit Saya", status hati di kartu.
*/

beforeEach(function (): void {
    $this->category = Category::factory()->create();
    $this->user = User::factory()->create();
    $this->recipe = Recipe::factory()->for($this->category)->create();
});

it('menambah dan menghapus favorit lewat JSON (toggle)', function (): void {
    $this->actingAs($this->user)
        ->postJson(route('recipes.favorite', $this->recipe))
        ->assertOk()
        ->assertExactJson(['favorited' => true, 'count' => 1, 'message' => 'Disimpan ke Favorit Saya ❤️']);

    $this->assertDatabaseHas('favorites', ['user_id' => $this->user->id, 'recipe_id' => $this->recipe->id]);

    $this->actingAs($this->user)
        ->postJson(route('recipes.favorite', $this->recipe))
        ->assertOk()
        ->assertJson(['favorited' => false, 'count' => 0]);

    $this->assertDatabaseMissing('favorites', ['user_id' => $this->user->id, 'recipe_id' => $this->recipe->id]);
});

it('menghitung jumlah penyimpan dari semua user', function (): void {
    User::factory()->count(2)->create()->each(fn (User $other) => $other->toggleFavorite($this->recipe));

    $this->actingAs($this->user)
        ->postJson(route('recipes.favorite', $this->recipe))
        ->assertJson(['favorited' => true, 'count' => 3]);
});

it('menolak toggle favorit dari tamu dengan 401', function (): void {
    $this->postJson(route('recipes.favorite', $this->recipe))->assertUnauthorized();

    expect(DB::table('favorites')->count())->toBe(0);
});

it('menolak toggle favorit dari user yang belum verifikasi email dengan 403', function (): void {
    $this->actingAs(User::factory()->unverified()->create())
        ->postJson(route('recipes.favorite', $this->recipe))
        ->assertForbidden();
});

it('mengembalikan 404 untuk resep yang tidak ada', function (): void {
    $this->actingAs($this->user)
        ->postJson('/resep/tidak-ada/favorit')
        ->assertNotFound();
});

it('dijaga unique index: 1 resep hanya bisa difavoritkan sekali oleh user yang sama', function (): void {
    DB::table('favorites')->insert(['user_id' => $this->user->id, 'recipe_id' => $this->recipe->id]);

    expect(fn () => DB::table('favorites')->insert(['user_id' => $this->user->id, 'recipe_id' => $this->recipe->id]))
        ->toThrow(UniqueConstraintViolationException::class);
});

it('menampilkan hanya resep favorit milik user di halaman Favorit Saya', function (): void {
    $mine = Recipe::factory()->for($this->category)->create(['title' => 'Gulai Favoritku']);
    Recipe::factory()->for($this->category)->create(['title' => 'Bukan Favorit']);
    $othersFavorite = Recipe::factory()->for($this->category)->create(['title' => 'Favorit Orang Lain']);

    $this->user->toggleFavorite($mine);
    User::factory()->create()->toggleFavorite($othersFavorite);

    $this->actingAs($this->user)
        ->get(route('favorites.index'))
        ->assertOk()
        ->assertSee('Gulai Favoritku')
        ->assertDontSee('Bukan Favorit')
        ->assertDontSee('Favorit Orang Lain');
});

it('mengurutkan Favorit Saya dari yang terakhir disimpan', function (): void {
    $older = Recipe::factory()->for($this->category)->create(['title' => 'Disimpan Duluan']);
    $newer = Recipe::factory()->for($this->category)->create(['title' => 'Disimpan Belakangan']);

    $this->travelTo(now()->subDay(), fn () => $this->user->toggleFavorite($older));
    $this->user->toggleFavorite($newer);

    $this->actingAs($this->user)
        ->get(route('favorites.index'))
        ->assertSeeInOrder(['Disimpan Belakangan', 'Disimpan Duluan']);
});

it('menandai hati yang sudah difavoritkan di kartu resep', function (): void {
    $this->user->toggleFavorite($this->recipe);

    $this->actingAs($this->user)
        ->get(route('recipes.index'))
        ->assertViewHas('recipes', fn ($recipes) => $recipes->first()->is_favorited === true);
});

it('mengarahkan tamu ke login saat membuka Favorit Saya', function (): void {
    $this->get(route('favorites.index'))->assertRedirect(route('login'));
});
