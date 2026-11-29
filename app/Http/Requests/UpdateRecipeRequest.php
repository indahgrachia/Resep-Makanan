<?php

namespace App\Http\Requests;

use App\Models\Recipe;

/**
 * Validasi form "Ubah Resep". Aturannya sama dengan StoreRecipeRequest,
 * ditambah opsi menghapus foto lama.
 */
class UpdateRecipeRequest extends StoreRecipeRequest
{
    /**
     * Hanya pemilik resep (RecipePolicy::update).
     */
    public function authorize(): bool
    {
        $recipe = $this->route('recipe');

        return $recipe instanceof Recipe
            && ($this->user()?->can('update', $recipe) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'remove_image' => ['nullable', 'boolean'],
        ];
    }

    /**
     * Apakah user mencentang "hapus foto"?
     */
    public function wantsToRemoveImage(): bool
    {
        return $this->boolean('remove_image');
    }
}
