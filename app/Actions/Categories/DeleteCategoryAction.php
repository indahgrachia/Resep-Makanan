<?php

namespace App\Actions\Categories;

use App\Models\Category;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Menghapus kategori.
 *
 * Perhatian: foreign key recipes.category_id memakai cascadeOnDelete(), jadi SEMUA resep
 * di kategori ini (beserta bahan, langkah, ulasan, favorit) ikut terhapus oleh database.
 * Database tidak tahu soal file foto, maka foto-foto resep dihapus di sini agar tidak
 * tertinggal sebagai file yatim di storage/app/public/recipes.
 */
class DeleteCategoryAction
{
    /**
     * @return int jumlah resep yang ikut terhapus
     */
    public function handle(Category $category): int
    {
        $recipeCount = $category->recipes()->count();
        $images = $category->recipes()->whereNotNull('image')->pluck('image')->all();

        DB::transaction(fn () => $category->delete());

        // Hapus file setelah database berhasil (bila transaksi gagal, foto tetap aman).
        if ($images !== []) {
            Storage::disk('public')->delete($images);
        }

        return $recipeCount;
    }
}
