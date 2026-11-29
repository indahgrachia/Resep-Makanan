<?php

use App\Actions\Recipes\SaveRecipeAction;
use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Recipe;
use App\Models\Step;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/*
| CRUD resep: form bertahap, Form Request, SaveRecipeAction (DB::transaction), upload foto, slug.
*/

beforeEach(function (): void {
    Storage::fake('public');

    $this->user = User::factory()->create();
    $this->category = Category::factory()->create(['name' => 'Sup & Soto']);
});

it('menampilkan form tulis resep untuk user yang login', function (): void {
    $this->actingAs($this->user)
        ->get(route('recipes.create'))
        ->assertOk()
        ->assertSee('Bagikan resep andalanmu')
        ->assertSee('recipeForm', false);
});

it('menyimpan resep baru beserta bahan, langkah, dan foto', function (): void {
    $photo = UploadedFile::fake()->image('soto.png', 800, 600);

    $response = $this->actingAs($this->user)
        ->post(route('recipes.store'), validRecipeData($this->category, ['image' => $photo]));

    $recipe = Recipe::query()->with(['ingredients', 'steps'])->sole();

    $response->assertRedirect(route('recipes.show', $recipe))
        ->assertSessionHas('toast.type', 'success');

    expect($recipe->slug)->toBe('soto-ayam-kuning')
        ->and($recipe->user_id)->toBe($this->user->id)
        ->and($recipe->ingredients->pluck('name')->all())->toBe(['Ayam', 'Air', 'Garam'])
        ->and($recipe->ingredients->pluck('order')->all())->toBe([1, 2, 3])
        ->and($recipe->ingredients[1]->quantity)->toBe('1.50')
        ->and($recipe->ingredients[2]->quantity)->toBeNull()
        ->and($recipe->steps)->toHaveCount(2)
        ->and($recipe->steps[0]->timer_minutes)->toBe(25)
        ->and($recipe->steps[1]->timer_minutes)->toBeNull();

    Storage::disk('public')->assertExists($recipe->image);
    expect($recipe->image)->toStartWith('recipes/');
});

it('menolak data yang tidak valid', function (array $overrides, string $errorField): void {
    $this->actingAs($this->user)
        ->post(route('recipes.store'), validRecipeData($this->category, $overrides))
        ->assertSessionHasErrors($errorField);

    expect(Recipe::count())->toBe(0);
})->with([
    'judul kosong' => [['title' => ''], 'title'],
    'kategori tidak ada' => [['category_id' => 9999], 'category_id'],
    'kesulitan asal' => [['difficulty' => 'mustahil'], 'difficulty'],
    'tanpa bahan' => [['ingredients' => [['quantity' => '', 'unit' => '', 'name' => '']]], 'ingredients'],
    'tanpa langkah' => [['steps' => []], 'steps'],
    'takaran bukan angka' => [['ingredients' => [['quantity' => 'sedikit', 'unit' => '', 'name' => 'Gula']]], 'ingredients.0.quantity'],
]);

it('menolak foto lebih dari 2 MB atau bukan gambar', function (UploadedFile $file): void {
    $this->actingAs($this->user)
        ->post(route('recipes.store'), validRecipeData($this->category, ['image' => $file]))
        ->assertSessionHasErrors('image');

    expect(Recipe::count())->toBe(0);
    Storage::disk('public')->assertDirectoryEmpty('recipes');
})->with([
    'terlalu besar' => fn () => UploadedFile::fake()->image('besar.png')->size(2049),
    'pdf' => fn () => UploadedFile::fake()->create('resep.pdf', 100, 'application/pdf'),
    'gif' => fn () => UploadedFile::fake()->image('animasi.gif'),
]);

it('menampilkan form ubah berisi data lama untuk pemilik', function (): void {
    $recipe = Recipe::factory()->for($this->user)->for($this->category)->create(['title' => 'Bakso Urat']);
    Ingredient::factory()->for($recipe)->create(['name' => 'Daging sapi', 'quantity' => 1.5, 'order' => 1]);

    $this->actingAs($this->user)
        ->get(route('recipes.edit', $recipe))
        ->assertOk()
        ->assertSee('Bakso Urat')
        ->assertViewHas('state', fn (array $state): bool => $state['title'] === 'Bakso Urat'
            && $state['ingredients'][0]['name'] === 'Daging sapi'
            && $state['ingredients'][0]['quantity'] === '1.5');
});

it('mengganti foto dan menghapus file foto lama saat resep diubah', function (): void {
    $oldPath = UploadedFile::fake()->image('lama.png')->store('recipes', 'public');
    $recipe = Recipe::factory()->for($this->user)->for($this->category)->complete()->create(['image' => $oldPath]);

    $this->actingAs($this->user)
        ->put(route('recipes.update', $recipe), validRecipeData($this->category, [
            'title' => 'Soto Ayam Baru',
            'image' => UploadedFile::fake()->image('baru.png'),
        ]))
        ->assertRedirect(route('recipes.show', 'soto-ayam-baru'));

    $recipe->refresh();

    Storage::disk('public')->assertMissing($oldPath);
    Storage::disk('public')->assertExists($recipe->image);
    expect($recipe->title)->toBe('Soto Ayam Baru')
        ->and($recipe->ingredients()->count())->toBe(3)  // bahan lama diganti
        ->and($recipe->steps()->count())->toBe(2);
});

it('menghapus foto bila user memilih "hapus foto"', function (): void {
    $oldPath = UploadedFile::fake()->image('lama.png')->store('recipes', 'public');
    $recipe = Recipe::factory()->for($this->user)->for($this->category)->create(['image' => $oldPath]);

    $this->actingAs($this->user)
        ->put(route('recipes.update', $recipe), validRecipeData($this->category, ['remove_image' => '1']));

    Storage::disk('public')->assertMissing($oldPath);
    expect($recipe->refresh()->image)->toBeNull();
});

it('melarang user lain membuka atau mengirim form ubah', function (): void {
    $recipe = Recipe::factory()->for($this->category)->create(['title' => 'Milik Orang Lain']);

    $this->actingAs($this->user)->get(route('recipes.edit', $recipe))->assertForbidden();

    $this->actingAs($this->user)
        ->put(route('recipes.update', $recipe), validRecipeData($this->category, ['title' => 'Dibajak']))
        ->assertForbidden();

    expect($recipe->refresh()->title)->toBe('Milik Orang Lain');
});

it('menghapus resep beserta foto, bahan, dan langkahnya', function (): void {
    $path = UploadedFile::fake()->image('foto.png')->store('recipes', 'public');
    $recipe = Recipe::factory()->for($this->user)->for($this->category)->complete()->create(['image' => $path]);

    $this->actingAs($this->user)
        ->delete(route('recipes.destroy', $recipe))
        ->assertRedirect(route('dashboard'));

    $this->assertModelMissing($recipe);
    Storage::disk('public')->assertMissing($path);
    expect(Ingredient::count())->toBe(0)->and(Step::count())->toBe(0);
});

it('mengizinkan admin menghapus resep orang lain, tapi tidak untuk user biasa', function (): void {
    $recipe = Recipe::factory()->for($this->category)->create();

    $this->actingAs($this->user)->delete(route('recipes.destroy', $recipe))->assertForbidden();
    $this->assertModelExists($recipe);

    // Admin menghapus dari halaman resep itu sendiri → diarahkan ke daftar resep (bukan 404)
    $this->actingAs(User::factory()->admin()->create())
        ->from(route('recipes.show', $recipe))
        ->delete(route('recipes.destroy', $recipe))
        ->assertRedirect(route('recipes.index'));
    $this->assertModelMissing($recipe);
});

// ---------------------------------------------------------------------
// Slug otomatis & unik
// ---------------------------------------------------------------------

it('membuat slug unik bila judul resep sama', function (): void {
    $first = Recipe::factory()->for($this->category)->create(['title' => 'Nasi Goreng']);
    $second = Recipe::factory()->for($this->category)->create(['title' => 'Nasi Goreng']);
    $third = Recipe::factory()->for($this->category)->create(['title' => 'Nasi Goreng']);

    expect([$first->slug, $second->slug, $third->slug])
        ->toBe(['nasi-goreng', 'nasi-goreng-2', 'nasi-goreng-3']);
});

it('memperbarui slug saat judul diubah, tanpa bentrok dengan dirinya sendiri', function (): void {
    $recipe = Recipe::factory()->for($this->category)->create(['title' => 'Sop Iga']);

    $recipe->update(['description' => 'Deskripsi baru saja.']);
    expect($recipe->refresh()->slug)->toBe('sop-iga');

    $recipe->update(['title' => 'Sop Iga Sapi']);
    expect($recipe->refresh()->slug)->toBe('sop-iga-sapi');
});

// ---------------------------------------------------------------------
// DB::transaction() — semua tersimpan, atau tidak sama sekali
// ---------------------------------------------------------------------

it('membatalkan penyimpanan resep baru dan menghapus fotonya bila gagal di tengah jalan', function (): void {
    $data = validRecipeData($this->category);
    $data['ingredients'] = [['name' => null, 'quantity' => null, 'unit' => null]]; // melanggar NOT NULL

    expect(fn () => app(SaveRecipeAction::class)->handle(
        author: $this->user,
        data: $data,
        image: UploadedFile::fake()->image('baru.png'),
    ))->toThrow(QueryException::class);

    expect(Recipe::count())->toBe(0)->and(Ingredient::count())->toBe(0);
    Storage::disk('public')->assertDirectoryEmpty('recipes');
});

it('mempertahankan resep & foto lama bila perubahan gagal di tengah jalan', function (): void {
    $oldPath = UploadedFile::fake()->image('lama.png')->store('recipes', 'public');
    $recipe = Recipe::factory()->for($this->user)->for($this->category)->complete(ingredients: 3)->create([
        'title' => 'Judul Lama',
        'image' => $oldPath,
    ]);

    $data = validRecipeData($this->category, ['title' => 'Judul Baru']);
    $data['steps'] = [['instruction' => null, 'timer_minutes' => null]]; // melanggar NOT NULL

    expect(fn () => app(SaveRecipeAction::class)->handle(
        author: $this->user,
        data: $data,
        image: UploadedFile::fake()->image('baru.png'),
        recipe: $recipe,
    ))->toThrow(QueryException::class);

    $recipe->refresh();
    expect($recipe->title)->toBe('Judul Lama')
        ->and($recipe->image)->toBe($oldPath)
        ->and($recipe->ingredients()->count())->toBe(3);

    Storage::disk('public')->assertExists($oldPath);
    expect(Storage::disk('public')->files('recipes'))->toBe([$oldPath]); // foto baru sudah dibersihkan
});

// ---------------------------------------------------------------------
// Kredit foto (resep contoh dari Wikimedia Commons)
// ---------------------------------------------------------------------

it('menghapus kredit foto lama saat pemilik mengganti atau menghapus foto', function (bool $replace): void {
    $oldPath = UploadedFile::fake()->image('lama.png')->store('recipes', 'public');
    $recipe = Recipe::factory()->for($this->user)->for($this->category)->create(['image' => $oldPath]);
    $recipe->forceFill(['image_credit' => 'Fotografer · CC BY-SA 4.0', 'image_credit_url' => 'https://commons.wikimedia.org/wiki/File:X.jpg'])->save();

    $change = $replace ? ['image' => UploadedFile::fake()->image('baru.png')] : ['remove_image' => '1'];

    $this->actingAs($this->user)
        ->put(route('recipes.update', $recipe), validRecipeData($this->category, $change))
        ->assertSessionHasNoErrors();

    expect($recipe->refresh())
        ->image_credit->toBeNull()
        ->image_credit_url->toBeNull();
})->with(['ganti foto' => true, 'hapus foto' => false]);

it('mempertahankan kredit foto bila foto tidak diubah', function (): void {
    $recipe = Recipe::factory()->for($this->user)->for($this->category)->create(['image' => 'recipes/lama.jpg']);
    $recipe->forceFill(['image_credit' => 'Fotografer · CC BY-SA 4.0'])->save();

    $this->actingAs($this->user)
        ->put(route('recipes.update', $recipe), validRecipeData($this->category, ['title' => 'Judul Baru Saja']));

    expect($recipe->refresh()->image_credit)->toBe('Fotografer · CC BY-SA 4.0');
});
