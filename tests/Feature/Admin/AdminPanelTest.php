<?php

use App\Models\Category;
use App\Models\Recipe;
use App\Models\Review;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/*
| Test Tahap 7: panel admin — CRUD kategori & moderasi resep/ulasan.
*/

beforeEach(function (): void {
    $this->admin = User::factory()->admin()->create();
    $this->category = Category::factory()->create(['name' => 'Sup & Soto', 'icon' => '🍲']);
});

// ---------------------------------------------------------------------
// Akses
// ---------------------------------------------------------------------

it('menolak user biasa membuka atau mengubah data admin', function (string $method, string $url): void {
    $this->actingAs(User::factory()->create())
        ->call($method, $url, ['name' => 'Coba', 'icon' => '🍜'])
        ->assertForbidden();
})->with([
    'daftar kategori' => ['GET', '/admin/kategori'],
    'form kategori' => ['GET', '/admin/kategori/buat'],
    'simpan kategori' => ['POST', '/admin/kategori'],
    'moderasi' => ['GET', '/admin/moderasi'],
]);

it('melarang user biasa menghapus kategori', function (): void {
    $this->actingAs(User::factory()->create())
        ->delete(route('admin.categories.destroy', $this->category))
        ->assertForbidden();

    $this->assertModelExists($this->category);
});

// ---------------------------------------------------------------------
// CRUD kategori
// ---------------------------------------------------------------------

it('menampilkan daftar kategori beserta jumlah resepnya', function (): void {
    Recipe::factory()->count(3)->for($this->category)->create();

    $this->actingAs($this->admin)
        ->get(route('admin.categories.index'))
        ->assertOk()
        ->assertSee('Sup &amp; Soto', false)
        ->assertSee('sup-soto')
        ->assertViewHas('categories', fn ($categories) => $categories->first()->recipes_count === 3);
});

it('menambah kategori baru dengan slug otomatis', function (): void {
    $this->actingAs($this->admin)
        ->post(route('admin.categories.store'), ['name' => '  Masakan Padang ', 'icon' => '🍛'])
        ->assertRedirect(route('admin.categories.index'))
        ->assertSessionHas('toast.type', 'success');

    $this->assertDatabaseHas('categories', ['name' => 'Masakan Padang', 'slug' => 'masakan-padang', 'icon' => '🍛']);
});

it('menolak nama kategori kosong atau kembar', function (array $data, string $field): void {
    $this->actingAs($this->admin)
        ->post(route('admin.categories.store'), $data)
        ->assertSessionHasErrors($field);

    expect(Category::count())->toBe(1);
})->with([
    'nama kosong' => [['name' => '', 'icon' => '🍛'], 'name'],
    'nama kembar' => [['name' => 'Sup & Soto', 'icon' => '🍛'], 'name'],
    'ikon kosong' => [['name' => 'Minuman', 'icon' => ''], 'icon'],
]);

it('mengubah kategori: nama sendiri boleh dipakai lagi, slug ikut diperbarui', function (): void {
    $this->actingAs($this->admin)
        ->put(route('admin.categories.update', $this->category), ['name' => 'Sup & Soto', 'icon' => '🍜'])
        ->assertSessionHasNoErrors();
    expect($this->category->refresh()->icon)->toBe('🍜');

    $this->actingAs($this->admin)
        ->put(route('admin.categories.update', $this->category), ['name' => 'Aneka Sup', 'icon' => '🍜'])
        ->assertRedirect(route('admin.categories.index'));
    expect($this->category->refresh()->slug)->toBe('aneka-sup');
});

it('menghapus kategori beserta resep dan foto resepnya', function (): void {
    Storage::fake('public');
    $photo = UploadedFile::fake()->image('soto.png')->store('recipes', 'public');
    $withPhoto = Recipe::factory()->for($this->category)->create(['image' => $photo]);
    $withoutPhoto = Recipe::factory()->for($this->category)->create();
    $otherCategoryRecipe = Recipe::factory()->create();

    $this->actingAs($this->admin)
        ->delete(route('admin.categories.destroy', $this->category))
        ->assertRedirect(route('admin.categories.index'))
        ->assertSessionHas('toast.message', 'Kategori “Sup & Soto” dihapus beserta 2 resep di dalamnya.');

    $this->assertModelMissing($this->category);
    $this->assertModelMissing($withPhoto);
    $this->assertModelMissing($withoutPhoto);
    $this->assertModelExists($otherCategoryRecipe);
    Storage::disk('public')->assertMissing($photo);
});

it('menampilkan peringatan jumlah resep pada tombol hapus kategori', function (): void {
    Recipe::factory()->count(2)->for($this->category)->create();

    $this->actingAs($this->admin)
        ->get(route('admin.categories.index'))
        ->assertSee('2 resep di kategori ini');
});

// ---------------------------------------------------------------------
// Moderasi
// ---------------------------------------------------------------------

it('menampilkan statistik dan daftar resep untuk dimoderasi', function (): void {
    Recipe::factory()->for($this->category)->create(['title' => 'Soto Mencurigakan']);
    Review::factory()->create(['rating' => 1]);

    $this->actingAs($this->admin)
        ->get(route('admin.moderation'))
        ->assertOk()
        ->assertSee('Soto Mencurigakan')
        ->assertViewHas('stats', fn (array $stats) => $stats['recipes'] === 2 && $stats['lowReviews'] === 1);
});

it('mencari resep di moderasi berdasarkan nama penulis', function (): void {
    $spammer = User::factory()->create(['name' => 'Akun Spam']);
    Recipe::factory()->for($spammer)->for($this->category)->create(['title' => 'Promo Judi']);
    Recipe::factory()->for($this->category)->create(['title' => 'Soto Biasa']);

    $this->actingAs($this->admin)
        ->get(route('admin.moderation', ['q' => 'Spam']))
        ->assertSee('Promo Judi')
        ->assertDontSee('Soto Biasa');
});

it('memfilter ulasan dengan rating rendah', function (): void {
    Review::factory()->create(['rating' => 1, 'comment' => 'Ulasan kasar sekali']);
    Review::factory()->create(['rating' => 5, 'comment' => 'Ulasan yang manis']);

    $this->actingAs($this->admin)
        ->get(route('admin.moderation', ['tab' => 'ulasan', 'rendah' => 1]))
        ->assertOk()
        ->assertSee('Ulasan kasar sekali')
        ->assertDontSee('Ulasan yang manis');
});

it('menghapus resep dari halaman moderasi dan kembali ke moderasi', function (): void {
    $recipe = Recipe::factory()->for($this->category)->create();
    $moderationUrl = route('admin.moderation', ['q' => 'x']);

    $this->actingAs($this->admin)
        ->from($moderationUrl)
        ->delete(route('recipes.destroy', $recipe))
        ->assertRedirect($moderationUrl)
        ->assertSessionHas('toast.type', 'success');

    $this->assertModelMissing($recipe);
});

it('menghapus ulasan dari halaman moderasi dan kembali ke moderasi', function (): void {
    $review = Review::factory()->create();
    $moderationUrl = route('admin.moderation', ['tab' => 'ulasan']);

    $this->actingAs($this->admin)
        ->from($moderationUrl)
        ->delete(route('reviews.destroy', $review))
        ->assertRedirect($moderationUrl);

    $this->assertModelMissing($review);
});

it('menolak parameter moderasi yang tidak valid', function (): void {
    $this->actingAs($this->admin)
        ->get(route('admin.moderation', ['tab' => 'rahasia']))
        ->assertSessionHasErrors('tab');
});
