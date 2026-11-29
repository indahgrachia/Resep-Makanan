<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReviewRequest;
use App\Models\Recipe;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class ReviewController extends Controller
{
    /**
     * Simpan ulasan. Validasi + izin di StoreReviewRequest, rate limit di route (throttle:reviews).
     */
    public function store(StoreReviewRequest $request, Recipe $recipe): RedirectResponse
    {
        $recipe->reviews()
            ->make($request->validated())
            ->user()->associate($request->user())
            ->save();

        return redirect()
            ->to(route('recipes.show', $recipe).'#ulasan')
            ->with('toast', ['type' => 'success', 'message' => 'Terima kasih atas ulasanmu! ⭐']);
    }

    /**
     * Hapus ulasan (pemilik ulasan atau admin).
     */
    public function destroy(Review $review): RedirectResponse
    {
        Gate::authorize('delete', $review);

        $review->delete();

        return back()->with('toast', ['type' => 'success', 'message' => 'Ulasan sudah dihapus.']);
    }
}
