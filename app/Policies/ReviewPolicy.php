<?php

namespace App\Policies;

use App\Models\Recipe;
use App\Models\Review;
use App\Models\User;

class ReviewPolicy
{
    /**
     * Boleh mengulas bila: bukan penulis resep DAN belum pernah mengulas resep ini.
     * (Aturan unik juga dijaga oleh StoreReviewRequest dan unique index di database.)
     */
    public function create(User $user, Recipe $recipe): bool
    {
        if ($user->id === $recipe->user_id) {
            return false;
        }

        // Bila ulasan sudah dimuat (halaman detail), cek di memori tanpa query tambahan.
        if ($recipe->relationLoaded('reviews')) {
            return ! $recipe->reviews->contains('user_id', $user->id);
        }

        return ! $recipe->reviews()->where('user_id', $user->id)->exists();
    }

    /**
     * Pemilik ulasan boleh menghapus ulasannya; admin boleh menghapus ulasan siapa pun.
     */
    public function delete(User $user, Review $review): bool
    {
        return $user->id === $review->user_id || $user->isAdmin();
    }
}
