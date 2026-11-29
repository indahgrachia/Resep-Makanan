<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Query string halaman moderasi: /admin/moderasi?tab=ulasan&q=kata&rendah=1
 */
class ModerationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('admin') ?? false;
    }

    /**
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'tab' => ['nullable', 'in:resep,ulasan'],
            'q' => ['nullable', 'string', 'max:100'],
            'rendah' => ['nullable', 'boolean'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /** Tab aktif: "resep" (default) atau "ulasan". */
    public function tab(): string
    {
        return $this->validated('tab') === 'ulasan' ? 'ulasan' : 'resep';
    }

    /** Kata kunci pencarian yang sudah dirapikan (null bila kosong). */
    public function keyword(): ?string
    {
        $keyword = trim((string) $this->validated('q'));

        return $keyword === '' ? null : $keyword;
    }

    /** Hanya tampilkan ulasan dengan rating rendah (1–2 bintang)? */
    public function onlyLowRatings(): bool
    {
        return $this->boolean('rendah');
    }
}
