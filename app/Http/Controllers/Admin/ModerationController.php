<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ModerationRequest;
use App\Models\Recipe;
use App\Models\Review;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

/**
 * Halaman moderasi: daftar resep & ulasan terbaru untuk ditinjau admin.
 * Penghapusan memakai route recipes.destroy & reviews.destroy (Policy mengizinkan admin).
 */
class ModerationController extends Controller
{
    public function __invoke(ModerationRequest $request): View
    {
        $tab = $request->tab();
        $keyword = $request->keyword();

        return view('admin.moderation', [
            'tab' => $tab,
            'keyword' => $keyword,
            'onlyLowRatings' => $request->onlyLowRatings(),
            'stats' => [
                'recipes' => Recipe::count(),
                'reviews' => Review::count(),
                'users' => User::count(),
                'lowReviews' => Review::query()->where('rating', '<=', 2)->count(),
            ],
            'recipes' => $tab === 'resep' ? $this->recipes($keyword) : null,
            'reviews' => $tab === 'ulasan' ? $this->reviews($keyword, $request->onlyLowRatings()) : null,
        ]);
    }

    /**
     * Resep terbaru, bisa dicari berdasarkan judul/bahan atau nama penulis.
     *
     * @return LengthAwarePaginator<int, Recipe>
     */
    private function recipes(?string $keyword): LengthAwarePaginator
    {
        return Recipe::query()
            ->with(['user:id,name,username', 'category:id,name,icon'])
            ->withStats()
            ->when($keyword, fn (Builder $query, string $keyword) => $query->where(
                fn (Builder $inner) => $inner->search($keyword)
                    ->orWhereHas('user', fn (Builder $user) => $user->where('name', 'like', "%{$keyword}%")->orWhere('username', 'like', "%{$keyword}%")),
            ))
            ->latest()
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();
    }

    /**
     * Ulasan terbaru, bisa dicari berdasarkan isi komentar/nama pengulas, atau hanya rating rendah.
     *
     * @return LengthAwarePaginator<int, Review>
     */
    private function reviews(?string $keyword, bool $onlyLowRatings): LengthAwarePaginator
    {
        return Review::query()
            ->with(['user:id,name,username', 'recipe:id,title,slug'])
            ->when($onlyLowRatings, fn (Builder $query) => $query->where('rating', '<=', 2))
            ->when($keyword, fn (Builder $query, string $keyword) => $query->where(
                fn (Builder $inner) => $inner->where('comment', 'like', "%{$keyword}%")
                    ->orWhereHas('user', fn (Builder $user) => $user->where('name', 'like', "%{$keyword}%")),
            ))
            ->latest()
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();
    }
}
