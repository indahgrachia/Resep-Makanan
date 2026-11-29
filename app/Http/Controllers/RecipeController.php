<?php

namespace App\Http\Controllers;

use App\Actions\Recipes\DeleteRecipeAction;
use App\Actions\Recipes\SaveRecipeAction;
use App\Enums\Difficulty;
use App\Http\Requests\FilterRecipesRequest;
use App\Http\Requests\StoreRecipeRequest;
use App\Http\Requests\UpdateRecipeRequest;
use App\Models\Category;
use App\Models\Recipe;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Resource controller resep.
 * index & show: Tahap 4. create–destroy: Tahap 5. cook (Mode Memasak): Tahap 6.
 */
class RecipeController extends Controller
{
    /**
     * Daftar resep + pencarian, filter kategori & waktu masak, urutan, pagination.
     */
    public function index(FilterRecipesRequest $request): View
    {
        $filters = $request->filters();

        $recipes = Recipe::query()
            ->forCard($request->user())
            ->filter($filters)
            ->paginate(12)
            ->withQueryString(); // agar filter tetap terbawa saat pindah halaman

        return view('recipes.index', [
            'recipes' => $recipes,
            'filters' => $filters,
            'categories' => Category::query()->ordered()->withCount('recipes')->get(),
            'cookingTimes' => Recipe::COOKING_TIME_FILTERS,
            'sortOptions' => Recipe::SORT_OPTIONS,
        ]);
    }

    /**
     * Detail resep: info, bahan, langkah, rating, ulasan, dan resep serupa.
     */
    public function show(Request $request, Recipe $recipe): View
    {
        $viewer = $request->user();
        $recipe->loadForDetail($viewer);

        return view('recipes.show', [
            'recipe' => $recipe,
            'ratingBreakdown' => $recipe->ratingBreakdown(),
            'canReview' => $viewer?->can('create', [Review::class, $recipe]) ?? false,
            'userReview' => $viewer ? $recipe->reviews->firstWhere('user_id', $viewer->id) : null,
            'relatedRecipes' => Recipe::query()
                ->forCard($viewer)
                ->relatedTo($recipe)
                ->popular()
                ->take(3)
                ->get(),
        ]);
    }

    /**
     * Mode Memasak: layar penuh, satu langkah per layar, dengan timer.
     */
    public function cook(Recipe $recipe): View
    {
        $recipe->load(['steps', 'ingredients']);

        return view('recipes.cook', [
            'recipe' => $recipe,
            'steps' => $recipe->cookingSteps(),
            'ingredients' => $recipe->ingredients->pluck('display_text')->all(),
        ]);
    }

    /**
     * Form bertahap "Tulis Resep".
     */
    public function create(): View
    {
        Gate::authorize('create', Recipe::class);

        return $this->formView(new Recipe);
    }

    /**
     * Simpan resep baru. Validasi di StoreRecipeRequest, logika simpan di SaveRecipeAction.
     */
    public function store(StoreRecipeRequest $request, SaveRecipeAction $saveRecipe): RedirectResponse
    {
        $recipe = $saveRecipe->handle(
            author: $request->user(),
            data: $request->recipeData(),
            image: $request->file('image'),
        );

        return redirect()
            ->route('recipes.show', $recipe)
            ->with('toast', ['type' => 'success', 'message' => 'Resep berhasil diterbitkan. Selamat memasak!']);
    }

    /**
     * Form ubah resep (hanya pemilik).
     */
    public function edit(Recipe $recipe): View
    {
        Gate::authorize('update', $recipe);

        return $this->formView($recipe->load(['ingredients', 'steps']));
    }

    /**
     * Simpan perubahan resep. Izin dicek di UpdateRecipeRequest::authorize().
     */
    public function update(UpdateRecipeRequest $request, Recipe $recipe, SaveRecipeAction $saveRecipe): RedirectResponse
    {
        $recipe = $saveRecipe->handle(
            author: $request->user(),
            data: $request->recipeData(),
            image: $request->file('image'),
            recipe: $recipe,
            removeImage: $request->wantsToRemoveImage(),
        );

        return redirect()
            ->route('recipes.show', $recipe)
            ->with('toast', ['type' => 'success', 'message' => 'Perubahan resep tersimpan.']);
    }

    /**
     * Hapus resep (pemilik, atau admin untuk moderasi).
     * - Pemilik            → kembali ke "Resep Saya"
     * - Admin (moderasi)   → kembali ke halaman sebelumnya (mis. /admin/moderasi),
     *                        kecuali bila halaman sebelumnya adalah resep yang baru dihapus.
     */
    public function destroy(Request $request, Recipe $recipe, DeleteRecipeAction $deleteRecipe): RedirectResponse
    {
        Gate::authorize('delete', $recipe);

        $isOwner = $request->user()?->id === $recipe->user_id;
        $previous = url()->previous();
        $cameFromRecipePage = strtok($previous, '?#') === route('recipes.show', $recipe);

        $deleteRecipe->handle($recipe);

        $target = match (true) {
            $isOwner => route('dashboard'),
            $cameFromRecipePage || $previous === url()->current() => route('recipes.index'),
            default => $previous,
        };

        return redirect()
            ->to($target)
            ->with('toast', ['type' => 'success', 'message' => 'Resep sudah dihapus.']);
    }

    /**
     * View form (dipakai bersama oleh create & edit).
     * old() dipakai agar isian user tidak hilang ketika validasi gagal.
     */
    private function formView(Recipe $recipe): View
    {
        $state = $recipe->toFormState();

        foreach (array_keys($state) as $field) {
            if ($field !== 'image_url') {
                $state[$field] = old($field, $state[$field]);
            }
        }

        return view($recipe->exists ? 'recipes.edit' : 'recipes.create', [
            'recipe' => $recipe,
            'state' => $state,
            'categories' => Category::query()->ordered()->get(['id', 'name', 'icon']),
            'difficulties' => Difficulty::options(),
        ]);
    }
}
