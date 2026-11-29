<?php

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\ModerationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\RecipeController;
use App\Http\Controllers\ReviewController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Catatan
|--------------------------------------------------------------------------
| - Model Recipe & Category memakai slug sebagai route key (getRouteKeyName),
|   jadi {recipe} pada Route::resource otomatis dicari berdasarkan slug.
| - URL "buat" & "ubah" diatur lewat Route::resourceVerbs() di AppServiceProvider.
| - Route /resep/buat didaftarkan SEBELUM /resep/{recipe:slug} agar kata "buat"
|   tidak dianggap sebagai slug resep.
*/

Route::get('/', HomeController::class)->name('home');

// ---------------------------------------------------------------------
// Area user yang sudah login & verifikasi email
// ---------------------------------------------------------------------
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dapur-saya', DashboardController::class)->name('dashboard');

    // /resep/buat, POST /resep, /resep/{slug}/ubah, PUT/PATCH & DELETE /resep/{slug}
    Route::resource('resep', RecipeController::class)
        ->except(['index', 'show'])
        ->parameters(['resep' => 'recipe'])
        ->names('recipes');

    Route::post('resep/{recipe:slug}/ulasan', [ReviewController::class, 'store'])
        ->middleware('throttle:reviews')
        ->name('recipes.reviews.store');

    Route::delete('ulasan/{review}', [ReviewController::class, 'destroy'])
        ->name('reviews.destroy');

    Route::post('resep/{recipe:slug}/favorit', [FavoriteController::class, 'toggle'])
        ->middleware('throttle:favorites')
        ->name('recipes.favorite');

    Route::get('favorit', [FavoriteController::class, 'index'])->name('favorites.index');
});

// ---------------------------------------------------------------------
// Halaman publik (didaftarkan setelah /resep/buat)
// ---------------------------------------------------------------------
Route::resource('resep', RecipeController::class)
    ->only(['index', 'show'])
    ->parameters(['resep' => 'recipe'])
    ->names('recipes');

Route::get('resep/{recipe:slug}/masak', [RecipeController::class, 'cook'])->name('recipes.cook');

// ---------------------------------------------------------------------
// Panel admin: hanya untuk user dengan Gate "admin"
// ---------------------------------------------------------------------
Route::middleware(['auth', 'verified', 'can:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::redirect('/', '/admin/kategori')->name('index');

        Route::resource('kategori', CategoryController::class)
            ->except(['show'])
            ->parameters(['kategori' => 'category'])
            ->names('categories');

        Route::get('moderasi', ModerationController::class)->name('moderation');
    });

require __DIR__.'/settings.php';
