<?php

namespace App\Actions\Recipes;

use App\Models\Recipe;
use Illuminate\Support\Facades\Storage;

/**
 * Menghapus resep beserta fotonya.
 * Bahan, langkah, ulasan, dan favorit ikut terhapus otomatis (cascadeOnDelete di migration).
 */
class DeleteRecipeAction
{
    public function handle(Recipe $recipe): void
    {
        $image = $recipe->image;

        $recipe->delete();

        if ($image !== null) {
            Storage::disk('public')->delete($image);
        }
    }
}
