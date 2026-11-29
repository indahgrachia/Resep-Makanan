<?php

namespace App\Policies;

use App\Models\Recipe;
use App\Models\User;

/**
 * Aturan siapa boleh melakukan apa terhadap resep.
 * Dipanggil lewat: Gate::authorize('update', $recipe), @can('update', $recipe),
 * atau middleware can:update,recipe.
 */
class RecipePolicy
{
    /**
     * Semua orang (termasuk tamu) boleh melihat daftar resep.
     * "?User" = parameter boleh null, artinya tamu juga dicek oleh policy ini.
     */
    public function viewAny(?User $user): bool
    {
        return true;
    }

    public function view(?User $user, Recipe $recipe): bool
    {
        return true;
    }

    /**
     * Semua user yang login boleh menulis resep.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Hanya pemilik yang boleh mengedit resepnya.
     */
    public function update(User $user, Recipe $recipe): bool
    {
        return $this->isOwner($user, $recipe);
    }

    /**
     * Pemilik boleh menghapus resepnya; admin boleh menghapus resep siapa pun (moderasi).
     */
    public function delete(User $user, Recipe $recipe): bool
    {
        return $this->isOwner($user, $recipe) || $user->isAdmin();
    }

    private function isOwner(User $user, Recipe $recipe): bool
    {
        return $user->id === $recipe->user_id;
    }
}
