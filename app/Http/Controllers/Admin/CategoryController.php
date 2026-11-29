<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Categories\DeleteCategoryAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCategoryRequest;
use App\Http\Requests\Admin\UpdateCategoryRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * CRUD kategori untuk admin.
 * Akses dijaga 2 lapis: middleware can:admin (routes/web.php) + authorize() di Form Request.
 */
class CategoryController extends Controller
{
    /** Emoji yang ditawarkan di form (admin tetap boleh mengetik emoji lain). */
    private const array ICON_SUGGESTIONS = ['🍛', '🍲', '🍜', '🍤', '🍰', '🥤', '🍳', '🥗', '🌶️', '🍗', '🐟', '🍞', '🍚', '🥟', '🍢', '🧁'];

    public function index(): View
    {
        return view('admin.categories.index', [
            'categories' => Category::query()->ordered()->withCount('recipes')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.categories.create', [
            'category' => new Category(['icon' => '🍽️']),
            'icons' => self::ICON_SUGGESTIONS,
        ]);
    }

    public function store(StoreCategoryRequest $request): RedirectResponse
    {
        $category = Category::create($request->validated());

        return redirect()
            ->route('admin.categories.index')
            ->with('toast', ['type' => 'success', 'message' => "Kategori “{$category->name}” ditambahkan."]);
    }

    public function edit(Category $category): View
    {
        return view('admin.categories.edit', [
            'category' => $category,
            'icons' => self::ICON_SUGGESTIONS,
        ]);
    }

    public function update(UpdateCategoryRequest $request, Category $category): RedirectResponse
    {
        $category->update($request->validated());

        return redirect()
            ->route('admin.categories.index')
            ->with('toast', ['type' => 'success', 'message' => "Kategori “{$category->name}” diperbarui."]);
    }

    public function destroy(Category $category, DeleteCategoryAction $deleteCategory): RedirectResponse
    {
        $name = $category->name;
        $deletedRecipes = $deleteCategory->handle($category);

        $message = $deletedRecipes > 0
            ? "Kategori “{$name}” dihapus beserta {$deletedRecipes} resep di dalamnya."
            : "Kategori “{$name}” dihapus.";

        return redirect()
            ->route('admin.categories.index')
            ->with('toast', ['type' => 'success', 'message' => $message]);
    }
}
