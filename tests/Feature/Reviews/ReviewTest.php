<?php

use App\Models\Category;
use App\Models\Recipe;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;

/*
| Ulasan & rating: simpan, 1 ulasan per user per resep, validasi, rate limit, hapus, keamanan.
*/

beforeEach(function (): void {
    $this->category = Category::factory()->create();
    $this->user = User::factory()->create();
    $this->recipe = Recipe::factory()->for($this->category)->create();
});

it('menyimpan ulasan dengan rating dan komentar', function (): void {
    $this->actingAs($this->user)
        ->post(route('recipes.reviews.store', $this->recipe), ['rating' => 5, 'comment' => 'Mantap sekali!'])
        ->assertRedirect(route('recipes.show', $this->recipe).'#ulasan')
        ->assertSessionHas('toast.type', 'success');

    $this->assertDatabaseHas('reviews', [
        'user_id' => $this->user->id,
        'recipe_id' => $this->recipe->id,
        'rating' => 5,
        'comment' => 'Mantap sekali!',
    ]);
});

it('menyimpan ulasan tanpa komentar (komentar opsional)', function (): void {
    $this->actingAs($this->user)
        ->post(route('recipes.reviews.store', $this->recipe), ['rating' => 3])
        ->assertSessionHasNoErrors();

    expect(Review::sole()->comment)->toBeNull();
});

it('memperbarui rata-rata rating resep setelah ada ulasan', function (): void {
    Review::factory()->for($this->recipe)->create(['rating' => 5]);
    Review::factory()->for($this->recipe)->create(['rating' => 2]);

    $this->get(route('recipes.show', $this->recipe))
        ->assertOk()
        ->assertSee('3,5')
        ->assertSee('dari 2 ulasan');
});

// ---------------------------------------------------------------------
// 1 user = 1 ulasan per resep
// ---------------------------------------------------------------------

it('hanya mengizinkan 1 ulasan per user per resep', function (): void {
    Review::factory()->for($this->recipe)->for($this->user)->create(['rating' => 4]);

    $this->actingAs($this->user)
        ->post(route('recipes.reviews.store', $this->recipe), ['rating' => 1])
        ->assertRedirect(route('recipes.show', $this->recipe).'#ulasan')
        ->assertSessionHas('toast.message', 'Kamu sudah memberi ulasan untuk resep ini.');

    expect(Review::count())->toBe(1)
        ->and(Review::sole()->rating)->toBe(4);
});

it('tetap mengizinkan user yang sama mengulas resep lain', function (): void {
    Review::factory()->for($this->recipe)->for($this->user)->create();
    $another = Recipe::factory()->for($this->category)->create();

    $this->actingAs($this->user)
        ->post(route('recipes.reviews.store', $another), ['rating' => 5])
        ->assertSessionHas('toast.type', 'success');

    expect($this->user->reviews()->count())->toBe(2);
});

it('dijaga juga oleh unique index di database', function (): void {
    Review::factory()->for($this->recipe)->for($this->user)->create();

    expect(fn () => Review::factory()->for($this->recipe)->for($this->user)->create())
        ->toThrow(UniqueConstraintViolationException::class);
});

it('melarang penulis mengulas resepnya sendiri', function (): void {
    $own = Recipe::factory()->for($this->user)->for($this->category)->create();

    $this->actingAs($this->user)
        ->post(route('recipes.reviews.store', $own), ['rating' => 5])
        ->assertSessionHas('toast.message', 'Kamu tidak bisa mengulas resepmu sendiri.');

    expect(Review::count())->toBe(0);
});

it('mengarahkan tamu ke login saat mengirim ulasan', function (): void {
    $this->post(route('recipes.reviews.store', $this->recipe), ['rating' => 5])
        ->assertRedirect(route('login'));

    expect(Review::count())->toBe(0);
});

// ---------------------------------------------------------------------
// Validasi & rate limit
// ---------------------------------------------------------------------

it('memvalidasi rating harus bilangan 1 sampai 5', function (mixed $rating): void {
    $this->actingAs($this->user)
        ->post(route('recipes.reviews.store', $this->recipe), ['rating' => $rating])
        ->assertSessionHasErrors('rating');

    expect(Review::count())->toBe(0);
})->with(['nol' => 0, 'enam' => 6, 'teks' => 'lima', 'kosong' => null, 'desimal' => 4.5]);

it('membatasi komentar maksimal 1000 karakter', function (): void {
    $this->actingAs($this->user)
        ->post(route('recipes.reviews.store', $this->recipe), ['rating' => 5, 'comment' => str_repeat('a', 1001)])
        ->assertSessionHasErrors('comment');
});

it('membatasi maksimal 5 ulasan per menit (rate limit)', function (): void {
    $recipes = Recipe::factory()->count(6)->for($this->category)->create();

    foreach ($recipes->take(5) as $recipe) {
        $this->actingAs($this->user)->post(route('recipes.reviews.store', $recipe), ['rating' => 5]);
    }

    $this->actingAs($this->user)
        ->post(route('recipes.reviews.store', $recipes->last()), ['rating' => 5])
        ->assertSessionHas('toast.message', 'Terlalu banyak ulasan. Coba lagi sebentar lagi, ya.');

    expect(Review::count())->toBe(5);
});

// ---------------------------------------------------------------------
// Hapus & tampilan
// ---------------------------------------------------------------------

it('mengizinkan pemilik ulasan dan admin menghapus ulasan, tapi tidak user lain', function (): void {
    $review = Review::factory()->for($this->recipe)->for($this->user)->create();

    $this->actingAs(User::factory()->create())->delete(route('reviews.destroy', $review))->assertForbidden();
    $this->assertModelExists($review);

    $this->actingAs($this->user)->delete(route('reviews.destroy', $review))->assertSessionHas('toast.type', 'success');
    $this->assertModelMissing($review);

    $another = Review::factory()->for($this->recipe)->create();
    $this->actingAs(User::factory()->admin()->create())->delete(route('reviews.destroy', $another));
    $this->assertModelMissing($another);
});

it('menampilkan form bintang hanya untuk user yang boleh mengulas', function (): void {
    $this->get(route('recipes.show', $this->recipe))->assertSee('Masuk untuk memberi ulasan');

    $this->actingAs($this->user)->get(route('recipes.show', $this->recipe))->assertSee('Kirim ulasan');

    Review::factory()->for($this->recipe)->for($this->user)->create();
    $this->actingAs($this->user)->get(route('recipes.show', $this->recipe))
        ->assertDontSee('Kirim ulasan')
        ->assertSee('Kamu sudah memberi ulasan');
});

it('meng-escape isi komentar agar aman dari XSS', function (): void {
    Review::factory()->for($this->recipe)->create(['comment' => '<img src=x onerror="alert(1)">Enak']);

    $this->get(route('recipes.show', $this->recipe))
        ->assertOk()
        ->assertDontSee('<img src=x onerror="alert(1)">', false)
        ->assertSee('&lt;img src=x', false);
});
