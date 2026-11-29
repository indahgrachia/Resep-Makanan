<?php

namespace App\Http\Controllers;

use App\Models\Recipe;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * "Dapur Saya": daftar resep milik user yang sedang login.
     */
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        return view('dashboard', [
            'recipes' => Recipe::query()
                ->whereBelongsTo($user)
                ->forCard($user)
                ->sortBy('terbaru')
                ->paginate(12),
        ]);
    }
}
