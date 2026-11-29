<?php

use App\Models\Category;
use App\Models\Recipe;
use App\Models\User;

/*
| Otorisasi resep: RecipePolicy + middleware auth/verified.
| Aturan: semua orang boleh melihat; user login boleh menulis; HANYA pemilik boleh mengedit;
| pemilik ATAU admin boleh menghapus.
*/

beforeEach(function (): void {
    $this->category = Category::factory()->create();
    $this->owner = User::factory()->create();
    $this->other = User::factory()->create();
    $this->admin = User::factory()->admin()->create();
    $this->recipe = Recipe::factory()->for($this->owner)->for($this->category)->create(['title' => 'Resep Milik Pemilik']);
});

// ---------------------------------------------------------------------
// Policy (unit-level)
// ---------------------------------------------------------------------

it('menerapkan aturan RecipePolicy untuk setiap peran', function (string $actor, string $ability, bool $allowed): void {
    expect($this->{$actor}->can($ability, $this->recipe))->toBe($allowed);
})->with([
    'pemilik boleh edit' => ['owner', 'update', true],
    'pemilik boleh hapus' => ['owner', 'delete', true],
    'user lain TIDAK boleh edit' => ['other', 'update', false],
    'user lain TIDAK boleh hapus' => ['other', 'delete', false],
    'admin TIDAK boleh edit' => ['admin', 'update', false],
    'admin boleh hapus' => ['admin', 'delete', true],
]);

// ---------------------------------------------------------------------
// User lain tidak bisa edit (lewat HTTP)
// ---------------------------------------------------------------------

it('melarang user lain membuka form ubah, mengirim perubahan, atau menghapus', function (): void {
    $this->actingAs($this->other)->get(route('recipes.edit', $this->recipe))->assertForbidden();

    $this->actingAs($this->other)
        ->put(route('recipes.update', $this->recipe), validRecipeData($this->category, ['title' => 'Dibajak']))
        ->assertForbidden();

    $this->actingAs($this->other)->delete(route('recipes.destroy', $this->recipe))->assertForbidden();

    expect($this->recipe->refresh()->title)->toBe('Resep Milik Pemilik');
    $this->assertModelExists($this->recipe);
});

it('melarang admin mengedit resep orang lain (admin hanya boleh menghapus)', function (): void {
    $this->actingAs($this->admin)->get(route('recipes.edit', $this->recipe))->assertForbidden();

    $this->actingAs($this->admin)
        ->put(route('recipes.update', $this->recipe), validRecipeData($this->category, ['title' => 'Diubah Admin']))
        ->assertForbidden();

    expect($this->recipe->refresh()->title)->toBe('Resep Milik Pemilik');
});

it('mengizinkan pemilik membuka form ubah', function (): void {
    $this->actingAs($this->owner)->get(route('recipes.edit', $this->recipe))->assertOk();
});

// ---------------------------------------------------------------------
// Tombol aksi di halaman detail
// ---------------------------------------------------------------------

it('menampilkan tombol Ubah & Hapus sesuai hak akses', function (?string $actor, bool $seeEdit, bool $seeDelete): void {
    $request = $actor ? $this->actingAs($this->{$actor}) : $this;
    $response = $request->get(route('recipes.show', $this->recipe))->assertOk();

    $editUrl = route('recipes.edit', $this->recipe);
    $seeEdit ? $response->assertSee($editUrl, false) : $response->assertDontSee($editUrl, false);
    $seeDelete ? $response->assertSee('Tindakan ini tidak bisa dibatalkan') : $response->assertDontSee('Tindakan ini tidak bisa dibatalkan');
})->with([
    'tamu' => [null, false, false],
    'user lain' => ['other', false, false],
    'pemilik' => ['owner', true, true],
    'admin' => ['admin', false, true],
]);

// ---------------------------------------------------------------------
// Tamu & user belum verifikasi
// ---------------------------------------------------------------------

it('mengizinkan tamu melihat daftar & detail resep', function (): void {
    $this->get(route('recipes.index'))->assertOk();
    $this->get(route('recipes.show', $this->recipe))->assertOk()->assertSee('Resep Milik Pemilik');
});

it('mengarahkan tamu ke login untuk aksi yang butuh akun', function (string $method, string $routeName): void {
    $url = route($routeName, in_array($routeName, ['recipes.create', 'recipes.store'], true) ? [] : $this->recipe);

    $this->call($method, $url)->assertRedirect(route('login'));
    $this->assertModelExists($this->recipe);
})->with([
    'form tulis' => ['GET', 'recipes.create'],
    'simpan' => ['POST', 'recipes.store'],
    'form ubah' => ['GET', 'recipes.edit'],
    'update' => ['PUT', 'recipes.update'],
    'hapus' => ['DELETE', 'recipes.destroy'],
]);

it('meminta user yang belum verifikasi email untuk verifikasi dulu sebelum menulis resep', function (): void {
    $this->actingAs(User::factory()->unverified()->create())
        ->get(route('recipes.create'))
        ->assertRedirect(route('verification.notice'));
});
