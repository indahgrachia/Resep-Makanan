<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Recipe;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    /**
     * Beranda: kategori, resep populer, dan resep terbaru.
     * Semua query ada di sini (lewat scope Model), bukan di Blade.
     */
    public function __invoke(Request $request): View
    {
        $viewer = $request->user();

        return view('home', [
            'categories' => Category::query()->ordered()->get(),
            'popularRecipes' => Recipe::query()->forCard($viewer)->popular()->take(6)->get(),
            'latestRecipes' => Recipe::query()->forCard($viewer)->sortBy('terbaru')->take(6)->get(),
        ]);
    }
}
