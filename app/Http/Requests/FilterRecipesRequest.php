<?php

namespace App\Http\Requests;

use App\Models\Recipe;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\In;

/**
 * Validasi query string halaman daftar resep:
 * /resep?q=ayam&kategori=sup-soto&waktu=30&urut=rating
 */
class FilterRecipesRequest extends FormRequest
{
    /**
     * Halaman daftar resep terbuka untuk semua orang.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, ValidationRule|string|In>>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'kategori' => ['nullable', 'string', 'max:60'],
            'waktu' => ['nullable', Rule::in(array_map('strval', array_keys(Recipe::COOKING_TIME_FILTERS)))],
            'urut' => ['nullable', Rule::in(array_keys(Recipe::SORT_OPTIONS))],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * Filter yang sudah divalidasi & dirapikan, siap dikirim ke scope Recipe::filter().
     *
     * @return array{q: string|null, kategori: string|null, waktu: string|null, urut: string|null}
     */
    public function filters(): array
    {
        $clean = fn (string $key): ?string => filled($value = $this->validated($key)) ? trim((string) $value) : null;

        return [
            'q' => $clean('q'),
            'kategori' => $clean('kategori'),
            'waktu' => $clean('waktu'),
            'urut' => $clean('urut'),
        ];
    }
}
