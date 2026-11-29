<?php

use App\Enums\Role;
use App\Models\Category;
use App\Models\Recipe;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Storage;

/*
| Data contoh (php artisan db:seed): 30 resep lengkap dengan foto Wikimedia Commons & kreditnya.
*/

beforeEach(function (): void {
    Storage::fake('public');
    $this->seed(DatabaseSeeder::class);
});

it('membuat 1 admin, user demo, 8 kategori, dan 30 resep lengkap', function (): void {
    expect(User::query()->where('role', Role::Admin)->count())->toBe(1)
        ->and(User::query()->where('email', 'user@resepmasakan.test')->exists())->toBeTrue()
        ->and(Category::count())->toBe(8)
        ->and(Recipe::count())->toBe(30)
        ->and(Recipe::query()->doesntHave('ingredients')->count())->toBe(0)
        ->and(Recipe::query()->doesntHave('steps')->count())->toBe(0);
});

it('memasang foto asli & kredit untuk setiap resep contoh', function (): void {
    $recipes = Recipe::all();

    expect($recipes->whereNull('image'))->toBeEmpty()
        ->and($recipes->whereNull('image_credit'))->toBeEmpty();

    $recipes->each(function (Recipe $recipe): void {
        Storage::disk('public')->assertExists($recipe->image);
        expect($recipe->image)->toBe("recipes/{$recipe->slug}.jpg")
            ->and($recipe->image_credit)->toMatch('/ · (CC|Public domain)/')
            ->and($recipe->image_credit_url)->toStartWith('https://commons.wikimedia.org/wiki/File:');
    });
});

it('punya file foto & kredit untuk setiap resep di data seeder', function (): void {
    $credits = require database_path('seeders/data/photo-credits.php');

    Recipe::all()->each(function (Recipe $recipe) use ($credits): void {
        expect(database_path("seeders/images/{$recipe->slug}.jpg"))->toBeFile()
            ->and($credits)->toHaveKey($recipe->slug);
    });
});

it('tidak membuat resep bertanggal di masa depan', function (): void {
    expect(Recipe::query()->where('created_at', '>', now())->count())->toBe(0);
});

it('menampilkan kredit foto di halaman detail resep', function (): void {
    $recipe = Recipe::query()->where('slug', 'klepon-pandan')->sole();

    $this->get(route('recipes.show', $recipe))
        ->assertOk()
        ->assertSee('Foto:')
        ->assertSee('Ezagren · CC BY-SA 4.0')
        ->assertSee('https://commons.wikimedia.org/wiki/File:Kue_klepon.jpg', false);
});
