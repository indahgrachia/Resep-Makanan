<?php

namespace App\Http\Requests\Admin;

use App\Models\Category;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

/**
 * Validasi ubah kategori: sama dengan tambah, tapi nama boleh sama dengan miliknya sendiri.
 */
class UpdateCategoryRequest extends StoreCategoryRequest
{
    protected function uniqueName(): Unique
    {
        $category = $this->route('category');

        return Rule::unique(Category::class, 'name')
            ->ignore($category instanceof Category ? $category->id : null);
    }
}
