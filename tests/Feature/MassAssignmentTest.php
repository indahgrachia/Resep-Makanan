<?php

use App\Enums\Role;
use App\Models\Category;
use App\Models\Recipe;
use App\Models\Review;
use App\Models\User;

/*
| Keamanan $fillable: kolom sensitif (role, user_id, slug) TIDAK bisa disusupkan lewat form.
*/

it('tidak menjadikan user admin walau form register mengirim role=admin', function (): void {
    $this->post(route('register.store'), [
        'name' => 'Penyusup',
        'username' => 'penyusup',
        'email' => 'penyusup@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'role' => 'admin',
    ])->assertSessionHasNoErrors();

    $user = User::query()->where('username', 'penyusup')->sole();

    expect($user->role)->toBe(Role::User)
        ->and($user->isAdmin())->toBeFalse();
});

it('menyimpan username dalam huruf kecil dan menolak karakter aneh', function (): void {
    $this->post(route('register.store'), [
        'name' => 'Budi', 'username' => 'Budi_Masak', 'email' => 'budi@example.com',
        'password' => 'password', 'password_confirmation' => 'password',
    ]);
    expect(User::query()->where('email', 'budi@example.com')->value('username'))->toBe('budi_masak');

    auth()->logout(); // registrasi berhasil = otomatis login; keluar dulu agar bisa daftar lagi

    $this->post(route('register.store'), [
        'name' => 'Ani', 'username' => 'ani masak!', 'email' => 'ani@example.com',
        'password' => 'password', 'password_confirmation' => 'password',
    ])->assertSessionHasErrors('username');
});

it('selalu memakai user yang login sebagai pemilik resep, bukan user_id dari form', function (): void {
    $category = Category::factory()->create();
    $author = User::factory()->create();
    $victim = User::factory()->create();

    $this->actingAs($author)->post(route('recipes.store'), validRecipeData($category, [
        'user_id' => $victim->id,
        'slug' => 'slug-pilihan-sendiri',
    ]));

    $recipe = Recipe::sole();
    expect($recipe->user_id)->toBe($author->id)
        ->and($recipe->slug)->toBe('soto-ayam-kuning'); // slug tetap dibuat otomatis
});

it('selalu memakai user yang login sebagai pengulas, bukan user_id dari form', function (): void {
    $recipe = Recipe::factory()->for(Category::factory())->create();
    $reviewer = User::factory()->create();
    $victim = User::factory()->create();

    $this->actingAs($reviewer)->post(route('recipes.reviews.store', $recipe), [
        'rating' => 1,
        'user_id' => $victim->id,
        'recipe_id' => 999,
    ]);

    expect(Review::sole())
        ->user_id->toBe($reviewer->id)
        ->recipe_id->toBe($recipe->id);
});

it('tidak bisa memindahkan resep ke pemilik lain lewat form ubah', function (): void {
    $category = Category::factory()->create();
    $owner = User::factory()->create();
    $recipe = Recipe::factory()->for($owner)->for($category)->create();

    $this->actingAs($owner)->put(route('recipes.update', $recipe), validRecipeData($category, [
        'user_id' => User::factory()->create()->id,
    ]));

    expect($recipe->refresh()->user_id)->toBe($owner->id);
});
