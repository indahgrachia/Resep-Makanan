<?php

namespace App\Actions\Recipes;

use App\Http\Requests\StoreRecipeRequest;
use App\Models\Recipe;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Menyimpan resep beserta bahan, langkah, dan foto dalam satu transaksi.
 * Dipakai untuk membuat resep baru ($recipe = null) maupun mengubah resep lama.
 *
 * @phpstan-import-type RecipeData from StoreRecipeRequest
 */
class SaveRecipeAction
{
    /** Folder penyimpanan foto di disk "public" (storage/app/public/recipes). */
    public const string IMAGE_DIRECTORY = 'recipes';

    /**
     * @param  RecipeData  $data  data tervalidasi dari Store/UpdateRecipeRequest
     */
    public function handle(
        User $author,
        array $data,
        ?UploadedFile $image = null,
        ?Recipe $recipe = null,
        bool $removeImage = false,
    ): Recipe {
        $disk = Storage::disk('public');
        $oldImage = $recipe?->image;

        // 1. Simpan foto baru DULU (file tidak ikut di-rollback oleh database).
        $newImage = $image?->store(self::IMAGE_DIRECTORY, 'public');

        try {
            $recipe = DB::transaction(function () use ($author, $data, $recipe, $newImage, $removeImage): Recipe {
                $attributes = Arr::only($data, [
                    'category_id', 'title', 'description', 'cooking_time', 'servings', 'difficulty',
                ]);

                $imageChanged = false;

                if ($newImage !== null && $newImage !== false) {
                    $attributes['image'] = $newImage;
                    $imageChanged = true;
                } elseif ($removeImage) {
                    $attributes['image'] = null;
                    $imageChanged = true;
                }

                // 2. Buat atau perbarui resep (slug dibuat otomatis oleh model).
                if ($recipe === null) {
                    $recipe = $author->recipes()->create($attributes);
                } else {
                    // Foto diganti/dihapus → kredit foto lama (mis. Wikimedia) tidak berlaku lagi.
                    if ($imageChanged) {
                        $recipe->forceFill(['image_credit' => null, 'image_credit_url' => null]);
                    }

                    $recipe->update($attributes);
                }

                // 3. Ganti seluruh bahan & langkah dengan isi form terbaru, urut 1, 2, 3, ...
                $recipe->ingredients()->delete();
                $recipe->ingredients()->createMany(
                    collect($data['ingredients'])->values()->map(fn (array $row, int $index): array => [
                        'name' => $row['name'],
                        'quantity' => filled($row['quantity'] ?? null) ? $row['quantity'] : null,
                        'unit' => filled($row['unit'] ?? null) ? $row['unit'] : null,
                        'order' => $index + 1,
                    ])->all(),
                );

                $recipe->steps()->delete();
                $recipe->steps()->createMany(
                    collect($data['steps'])->values()->map(fn (array $row, int $index): array => [
                        'instruction' => $row['instruction'],
                        'timer_minutes' => filled($row['timer_minutes'] ?? null) ? (int) $row['timer_minutes'] : null,
                        'order' => $index + 1,
                    ])->all(),
                );

                return $recipe;
            });
        } catch (Throwable $exception) {
            // Database gagal → hapus foto baru agar tidak jadi file yatim.
            if (is_string($newImage)) {
                $disk->delete($newImage);
            }

            throw $exception;
        }

        // 4. Setelah tersimpan: hapus foto lama bila diganti atau dihapus.
        if ($oldImage !== null && (is_string($newImage) || $removeImage)) {
            $disk->delete($oldImage);
        }

        return $recipe;
    }
}
