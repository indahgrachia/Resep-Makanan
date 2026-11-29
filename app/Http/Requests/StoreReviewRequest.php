<?php

namespace App\Http\Requests;

use App\Models\Recipe;
use App\Models\Review;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * Validasi ulasan: rating 1–5 + komentar opsional.
 * Aturan "1 user = 1 ulasan per resep" dijaga di 3 lapis:
 *   1. ReviewPolicy::create()            (dipanggil di authorize() di bawah)
 *   2. unique(user_id, recipe_id)         (index di database)
 *   3. Tombol/form tidak ditampilkan bila sudah pernah mengulas
 */
class StoreReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', [Review::class, $this->recipe()]) ?? false;
    }

    /**
     * Bila tidak diizinkan (resep sendiri / sudah mengulas), kembali ke halaman resep
     * dengan toast yang ramah — bukan halaman error 403.
     */
    protected function failedAuthorization(): never
    {
        $recipe = $this->recipe();

        $message = $this->user()?->id === $recipe->user_id
            ? 'Kamu tidak bisa mengulas resepmu sendiri.'
            : 'Kamu sudah memberi ulasan untuk resep ini.';

        throw new HttpResponseException(
            redirect()
                ->to(route('recipes.show', $recipe).'#ulasan')
                ->with('toast', ['type' => 'error', 'message' => $message]),
        );
    }

    /**
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'rating.required' => 'Pilih jumlah bintang dulu, ya.',
            'rating.integer' => 'Rating harus berupa angka 1 sampai 5.',
            'rating.between' => 'Rating harus antara 1 sampai 5 bintang.',
            'comment.max' => 'Ulasan maksimal :max karakter.',
        ];
    }

    /**
     * Arahkan kembali ke bagian ulasan saat validasi gagal.
     */
    protected function getRedirectUrl(): string
    {
        return route('recipes.show', $this->recipe()).'#ulasan';
    }

    /**
     * Resep dari route model binding: /resep/{recipe:slug}/ulasan
     */
    public function recipe(): Recipe
    {
        /** @var Recipe */
        return $this->route('recipe');
    }
}
