<?php

namespace App\Http\Requests\Admin;

use App\Models\Category;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

/**
 * Validasi tambah kategori (khusus admin).
 */
class StoreCategoryRequest extends FormRequest
{
    /**
     * Lapis kedua setelah middleware can:admin di routes/web.php.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('admin') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => is_string($this->input('name')) ? trim($this->input('name')) : $this->input('name'),
            'icon' => is_string($this->input('icon')) ? trim($this->input('icon')) : $this->input('icon'),
        ]);
    }

    /**
     * @return array<string, array<int, ValidationRule|Unique|string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:50', $this->uniqueName()],
            'icon' => ['required', 'string', 'max:16'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama kategori wajib diisi.',
            'name.min' => 'Nama kategori minimal :min karakter.',
            'name.max' => 'Nama kategori maksimal :max karakter.',
            'name.unique' => 'Kategori dengan nama ini sudah ada.',
            'icon.required' => 'Pilih atau ketik satu emoji sebagai ikon.',
            'icon.max' => 'Ikon terlalu panjang. Cukup satu emoji.',
        ];
    }

    /**
     * Nama harus unik. Di UpdateCategoryRequest, kategori yang sedang diubah dikecualikan.
     */
    protected function uniqueName(): Unique
    {
        return Rule::unique(Category::class, 'name');
    }
}
