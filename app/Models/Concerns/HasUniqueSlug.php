<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Membuat slug unik secara otomatis dari kolom sumber (mis. "title" atau "name").
 *
 * Model yang memakai trait ini wajib punya method slugSource(): string.
 *
 * @mixin Model
 */
trait HasUniqueSlug
{
    /**
     * Laravel otomatis memanggil method "boot{NamaTrait}" saat model di-boot.
     */
    public static function bootHasUniqueSlug(): void
    {
        static::saving(function (Model $model): void {
            /** @var Model&self $model */
            $source = $model->slugSource();

            if (blank($model->slug) || $model->isDirty($source)) {
                $model->slug = $model->generateUniqueSlug((string) $model->getAttribute($source));
            }
        });
    }

    /**
     * Nama kolom yang menjadi sumber slug.
     */
    abstract public function slugSource(): string;

    /**
     * "Nasi Goreng" -> "nasi-goreng", lalu "nasi-goreng-2", "nasi-goreng-3", dst. bila sudah dipakai.
     */
    public function generateUniqueSlug(string $value): string
    {
        $base = Str::slug($value) ?: Str::lower(class_basename($this));
        $base = Str::limit($base, 120, '');
        $slug = $base;
        $counter = 2;

        while ($this->slugExists($slug)) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }

    /**
     * Cek apakah slug sudah dipakai record lain (record ini sendiri dikecualikan).
     */
    protected function slugExists(string $slug): bool
    {
        return static::query()
            ->where('slug', $slug)
            ->when($this->exists, fn ($query) => $query->whereKeyNot($this->getKey()))
            ->exists();
    }

    /**
     * Route model binding memakai slug: /resep/{recipe:slug}.
     */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
