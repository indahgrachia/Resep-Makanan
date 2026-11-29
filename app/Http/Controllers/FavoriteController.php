<?php

namespace App\Http\Controllers;

use App\Models\Recipe;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FavoriteController extends Controller
{
    /**
     * Halaman "Favorit Saya": resep yang disimpan user, terbaru disimpan di atas.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('favorites.index', [
            'recipes' => $user->favoriteRecipes()
                ->forCard($user)
                ->orderByPivot('created_at', 'desc')
                ->paginate(12),
        ]);
    }

    /**
     * Tambah/hapus favorit tanpa reload (dipanggil fetch() dari tombol hati).
     * Mengembalikan JSON: { favorited: bool, count: int, message: string }
     */
    public function toggle(Request $request, Recipe $recipe): JsonResponse
    {
        $favorited = $request->user()->toggleFavorite($recipe);

        return response()->json([
            'favorited' => $favorited,
            'count' => $recipe->favoritedBy()->count(),
            'message' => $favorited
                ? 'Disimpan ke Favorit Saya ❤️'
                : 'Dihapus dari Favorit Saya',
        ]);
    }
}
