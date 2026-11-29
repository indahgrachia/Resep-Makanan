<?php

use App\Enums\Difficulty;
use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
| Semua test bergaya Pest di folder Feature memakai TestCase Laravel dan
| database baru (RefreshDatabase, SQLite in-memory) untuk setiap test.
| Test di folder Unit berjalan tanpa Laravel & database (lebih cepat).
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Helper bersama
|--------------------------------------------------------------------------
*/

/**
 * Data form resep yang valid (seperti yang dikirim form bertahap); bisa ditimpa per test.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function validRecipeData(Category $category, array $overrides = []): array
{
    return [
        'title' => 'Soto Ayam Kuning',
        'category_id' => $category->id,
        'description' => 'Soto berkuah kuning yang segar dan harum.',
        'cooking_time' => 60,
        'servings' => 4,
        'difficulty' => Difficulty::Sedang->value,
        'ingredients' => [
            ['quantity' => '500', 'unit' => 'gram', 'name' => 'Ayam'],
            ['quantity' => '1,5', 'unit' => 'liter', 'name' => 'Air'],   // koma → 1.5
            ['quantity' => '', 'unit' => '', 'name' => 'Garam'],          // secukupnya
            ['quantity' => '', 'unit' => '', 'name' => ''],               // baris kosong → dibuang
        ],
        'steps' => [
            ['instruction' => 'Rebus ayam hingga matang.', 'timer_minutes' => '25'],
            ['instruction' => 'Tumis bumbu lalu masukkan ke kuah.', 'timer_minutes' => ''],
            ['instruction' => '', 'timer_minutes' => ''],                 // baris kosong → dibuang
        ],
        ...$overrides,
    ];
}
