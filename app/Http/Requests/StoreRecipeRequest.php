<?php

namespace App\Http\Requests;

use App\Enums\Difficulty;
use App\Models\Recipe;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\Exists;

/**
 * Validasi form "Tulis Resep" (info + bahan + langkah + foto).
 *
 * Bentuk data tervalidasi (dipakai juga oleh SaveRecipeAction):
 *
 * @phpstan-type RecipeData array{
 *     category_id: int|string,
 *     title: string,
 *     description: string,
 *     cooking_time: int|string,
 *     servings: int|string,
 *     difficulty: string,
 *     ingredients: list<array{name: string, quantity?: string|null, unit?: string|null}>,
 *     steps: list<array{instruction: string, timer_minutes?: int|string|null}>
 * }
 */
class StoreRecipeRequest extends FormRequest
{
    /**
     * Cek izin lewat RecipePolicy::create().
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', Recipe::class) ?? false;
    }

    /**
     * Rapikan input sebelum divalidasi:
     * - buang baris bahan/langkah yang benar-benar kosong (baris sisa di form)
     * - ubah takaran "1,5" (koma) menjadi "1.5" agar dikenali sebagai angka
     */
    protected function prepareForValidation(): void
    {
        $ingredients = collect(is_array($this->input('ingredients')) ? $this->input('ingredients') : [])
            ->filter(fn ($row): bool => is_array($row) && (filled($row['name'] ?? null) || filled($row['quantity'] ?? null) || filled($row['unit'] ?? null)))
            ->map(fn (array $row): array => [
                'name' => is_string($row['name'] ?? null) ? trim($row['name']) : ($row['name'] ?? null),
                'quantity' => is_string($row['quantity'] ?? null) ? str_replace(',', '.', trim($row['quantity'])) : ($row['quantity'] ?? null),
                'unit' => is_string($row['unit'] ?? null) ? trim($row['unit']) : ($row['unit'] ?? null),
            ])
            ->values()
            ->all();

        $steps = collect(is_array($this->input('steps')) ? $this->input('steps') : [])
            ->filter(fn ($row): bool => is_array($row) && (filled($row['instruction'] ?? null) || filled($row['timer_minutes'] ?? null)))
            ->map(fn (array $row): array => [
                'instruction' => is_string($row['instruction'] ?? null) ? trim($row['instruction']) : ($row['instruction'] ?? null),
                'timer_minutes' => $row['timer_minutes'] ?? null,
            ])
            ->values()
            ->all();

        $this->merge([
            'ingredients' => $ingredients,
            'steps' => $steps,
        ]);
    }

    /**
     * @return array<string, array<int, ValidationRule|string|Enum|Exists>>
     */
    public function rules(): array
    {
        return [
            // Langkah 1: Info
            'title' => ['required', 'string', 'min:3', 'max:120'],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')],
            'description' => ['required', 'string', 'min:10', 'max:2000'],
            'cooking_time' => ['required', 'integer', 'min:1', 'max:1440'],
            'servings' => ['required', 'integer', 'min:1', 'max:50'],
            'difficulty' => ['required', Rule::enum(Difficulty::class)],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],

            // Langkah 2: Bahan
            'ingredients' => ['required', 'array', 'min:1', 'max:50'],
            'ingredients.*.name' => ['required', 'string', 'max:100'],
            'ingredients.*.quantity' => ['nullable', 'numeric', 'min:0.01', 'max:999999'],
            'ingredients.*.unit' => ['nullable', 'string', 'max:30'],

            // Langkah 3: Langkah memasak
            'steps' => ['required', 'array', 'min:1', 'max:50'],
            'steps.*.instruction' => ['required', 'string', 'max:2000'],
            'steps.*.timer_minutes' => ['nullable', 'integer', 'min:1', 'max:600'],
        ];
    }

    /**
     * Nama kolom dalam bahasa Indonesia untuk pesan error.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'title' => 'judul',
            'category_id' => 'kategori',
            'description' => 'deskripsi',
            'cooking_time' => 'waktu masak',
            'servings' => 'porsi',
            'difficulty' => 'tingkat kesulitan',
            'image' => 'foto',
            'ingredients' => 'bahan',
            'ingredients.*.name' => 'nama bahan',
            'ingredients.*.quantity' => 'takaran',
            'ingredients.*.unit' => 'satuan',
            'steps' => 'langkah',
            'steps.*.instruction' => 'instruksi langkah',
            'steps.*.timer_minutes' => 'timer',
        ];
    }

    /**
     * Pesan error berbahasa Indonesia. Kunci tanpa nama kolom (mis. "required")
     * berlaku untuk semua kolom.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'required' => ':Attribute wajib diisi.',
            'string' => ':Attribute harus berupa teks.',
            'integer' => ':Attribute harus berupa bilangan bulat.',
            'numeric' => ':Attribute harus berupa angka.',
            'min.string' => ':Attribute minimal :min karakter.',
            'min.numeric' => ':Attribute minimal :min.',
            'max.string' => ':Attribute maksimal :max karakter.',
            'max.numeric' => ':Attribute maksimal :max.',
            'exists' => ':Attribute yang dipilih tidak valid.',
            'enum' => ':Attribute yang dipilih tidak valid.',
            'ingredients.min' => 'Tambahkan minimal 1 bahan.',
            'ingredients.required' => 'Tambahkan minimal 1 bahan.',
            'ingredients.max' => 'Maksimal :max bahan.',
            'steps.min' => 'Tambahkan minimal 1 langkah memasak.',
            'steps.required' => 'Tambahkan minimal 1 langkah memasak.',
            'steps.max' => 'Maksimal :max langkah.',
            'image.image' => 'File harus berupa gambar.',
            'image.mimes' => 'Foto harus berformat JPG, JPEG, PNG, atau WEBP.',
            'image.max' => 'Ukuran foto maksimal 2 MB.',
            'image.uploaded' => 'Foto gagal diunggah. Pastikan ukurannya tidak lebih dari 2 MB.',
        ];
    }

    /**
     * Data resep yang sudah valid, tanpa file foto (foto diproses terpisah oleh Action).
     *
     * @return RecipeData
     */
    public function recipeData(): array
    {
        return [
            'category_id' => $this->validated('category_id'),
            'title' => $this->validated('title'),
            'description' => $this->validated('description'),
            'cooking_time' => $this->validated('cooking_time'),
            'servings' => $this->validated('servings'),
            'difficulty' => $this->validated('difficulty'),
            'ingredients' => array_values(array_map(fn (array $row): array => [
                'name' => $row['name'],
                'quantity' => $row['quantity'] ?? null,
                'unit' => $row['unit'] ?? null,
            ], $this->validated('ingredients'))),
            'steps' => array_values(array_map(fn (array $row): array => [
                'instruction' => $row['instruction'],
                'timer_minutes' => $row['timer_minutes'] ?? null,
            ], $this->validated('steps'))),
        ];
    }
}
