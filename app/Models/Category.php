<?php

namespace App\Models;

use App\Models\Concerns\HasUniqueSlug;
use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string $icon
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property int|null $recipes_count
 */
class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory, HasUniqueSlug;

    /**
     * Slug tidak perlu diisi: dibuat otomatis oleh HasUniqueSlug.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'icon',
    ];

    public function slugSource(): string
    {
        return 'name';
    }

    // ------------------------------------------------------------------
    // Relasi
    // ------------------------------------------------------------------

    /**
     * @return HasMany<Recipe, $this>
     */
    public function recipes(): HasMany
    {
        return $this->hasMany(Recipe::class);
    }

    // ------------------------------------------------------------------
    // Query scope
    // ------------------------------------------------------------------

    /**
     * Urutkan berdasarkan nama (A–Z).
     *
     * @param  Builder<Category>  $query
     */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('name');
    }
}
