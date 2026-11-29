<?php

use App\Enums\Difficulty;
use App\Enums\Role;
use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Recipe;
use App\Models\Review;
use App\Models\Step;
use App\Models\User;

/*
| Unit test: fungsi murni (tanpa database & tanpa Laravel) — sangat cepat.
*/

it('memformat takaran bahan agar enak dibaca', function (float $value, string $expected): void {
    expect(Ingredient::formatQuantity($value))->toBe($expected);
})->with([
    'bilangan bulat' => [250, '250'],
    'setengah' => [0.5, '½'],
    'seperempat' => [0.25, '¼'],
    'tiga perempat' => [0.75, '¾'],
    'satu setengah' => [1.5, '1½'],
    'dua seperempat' => [2.25, '2¼'],
    'desimal biasa pakai koma' => [1.2, '1,2'],
    'dua desimal' => [0.33, '0,33'],
    'ribuan pakai titik' => [1500, '1.500'],
]);

it('memformat durasi masak dalam menit & jam', function (int $minutes, string $expected): void {
    expect(Recipe::formatDuration($minutes))->toBe($expected);
})->with([
    [5, '5 menit'],
    [45, '45 menit'],
    [60, '1 jam'],
    [90, '1 jam 30 menit'],
    [240, '4 jam'],
]);

it('menyediakan label & pilihan tingkat kesulitan', function (): void {
    expect(Difficulty::values())->toBe(['mudah', 'sedang', 'sulit'])
        ->and(Difficulty::options())->toBe(['mudah' => 'Mudah', 'sedang' => 'Sedang', 'sulit' => 'Sulit'])
        ->and(Difficulty::from('sulit')->label())->toBe('Sulit')
        ->and(Difficulty::Mudah->badgeClasses())->toContain('pandan');
});

it('menyediakan nilai & label peran pengguna', function (): void {
    expect(Role::values())->toBe(['admin', 'user'])
        ->and(Role::Admin->label())->toBe('Admin')
        ->and(Role::User->label())->toBe('Pengguna')
        ->and(Role::tryFrom('superadmin'))->toBeNull();
});

it('memakai $fillable di semua model, bukan $guarded = []', function (string $model): void {
    $defaults = (new ReflectionClass($model))->getDefaultProperties();

    expect($defaults['fillable'])->not->toBeEmpty()
        ->and($defaults['guarded'])->toBe(['*']); // nilai bawaan Laravel = semua kolom terjaga
})->with([
    User::class,
    Category::class,
    Recipe::class,
    Ingredient::class,
    Step::class,
    Review::class,
]);

it('tidak mengizinkan kolom sensitif diisi massal', function (string $model, array $forbidden): void {
    $fillable = (new ReflectionClass($model))->getDefaultProperties()['fillable'];

    expect(array_intersect($forbidden, $fillable))->toBeEmpty();
})->with([
    'role user' => [User::class, ['role', 'email_verified_at']],
    'pemilik & slug resep' => [Recipe::class, ['user_id', 'slug']],
    'pemilik ulasan' => [Review::class, ['user_id', 'recipe_id']],
    'slug kategori' => [Category::class, ['slug']],
]);
