<?php

namespace App\Models;

use App\Enums\Difficulty;
use App\Models\Concerns\HasUniqueSlug;
use Database\Factories\RecipeFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property int $user_id
 * @property int $category_id
 * @property string $title
 * @property string $slug
 * @property string $description
 * @property string|null $image
 * @property string|null $image_credit mis. "Sakurai Midori · CC BY-SA 3.0" (foto berlisensi Creative Commons)
 * @property string|null $image_credit_url halaman sumber foto
 * @property int $cooking_time
 * @property int $servings
 * @property Difficulty $difficulty
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property float|null $reviews_avg_rating
 * @property int|null $reviews_count
 * @property int|null $favorited_by_count
 * @property bool $is_favorited
 * @property-read string $image_url
 * @property-read float $average_rating
 * @property-read string $cooking_time_label
 * @property-read string $excerpt
 */
class Recipe extends Model
{
    /** @use HasFactory<RecipeFactory> */
    use HasFactory, HasUniqueSlug;

    /** Pilihan filter waktu masak: value di URL => label. */
    public const array COOKING_TIME_FILTERS = [
        '15' => '≤ 15 menit',
        '30' => '≤ 30 menit',
        '60' => '≤ 1 jam',
        'lama' => '> 1 jam',
    ];

    /** Pilihan urutan: value di URL => label. */
    public const array SORT_OPTIONS = [
        'terbaru' => 'Terbaru',
        'rating' => 'Rating tertinggi',
    ];

    /**
     * user_id & slug tidak masuk $fillable:
     * - user_id diisi lewat relasi: $user->recipes()->create([...])
     * - slug dibuat otomatis oleh HasUniqueSlug
     *
     * @var list<string>
     */
    protected $fillable = [
        'category_id',
        'title',
        'description',
        'image',
        'cooking_time',
        'servings',
        'difficulty',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'difficulty' => Difficulty::class,
            'cooking_time' => 'integer',
            'servings' => 'integer',
            'is_favorited' => 'boolean',
        ];
    }

    public function slugSource(): string
    {
        return 'title';
    }

    // ------------------------------------------------------------------
    // Relasi
    // ------------------------------------------------------------------

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return HasMany<Ingredient, $this>
     */
    public function ingredients(): HasMany
    {
        return $this->hasMany(Ingredient::class)->orderBy('order');
    }

    /**
     * @return HasMany<Step, $this>
     */
    public function steps(): HasMany
    {
        return $this->hasMany(Step::class)->orderBy('order');
    }

    /**
     * @return HasMany<Review, $this>
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /**
     * User yang memfavoritkan resep ini (tabel pivot "favorites").
     *
     * @return BelongsToMany<User, $this>
     */
    public function favoritedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'favorites')->withTimestamps();
    }

    // ------------------------------------------------------------------
    // Query scope
    // ------------------------------------------------------------------

    /**
     * Data yang dibutuhkan komponen recipe-card (mencegah N+1).
     *
     * @param  Builder<Recipe>  $query
     */
    public function scopeForCard(Builder $query, ?User $viewer = null): void
    {
        $query->with(['category', 'user:id,name,username'])
            ->withStats()
            ->withFavoriteStatus($viewer);
    }

    /**
     * Rata-rata rating + jumlah ulasan + jumlah favorit.
     * Hasil: reviews_avg_rating, reviews_count, favorited_by_count.
     *
     * @param  Builder<Recipe>  $query
     */
    public function scopeWithStats(Builder $query): void
    {
        $query->withAvg('reviews', 'rating')
            ->withCount(['reviews', 'favoritedBy']);
    }

    /**
     * Tambahkan kolom is_favorited (true/false) untuk user yang sedang login.
     *
     * @param  Builder<Recipe>  $query
     */
    public function scopeWithFavoriteStatus(Builder $query, ?User $viewer): void
    {
        if ($viewer === null) {
            return;
        }

        $query->withExists([
            'favoritedBy as is_favorited' => fn (Builder $q) => $q->whereKey($viewer->getKey()),
        ]);
    }

    /**
     * Cari berdasarkan judul ATAU nama bahan.
     *
     * @param  Builder<Recipe>  $query
     */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        $term = trim((string) $term);

        if ($term === '') {
            return;
        }

        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';

        $query->where(function (Builder $q) use ($like): void {
            $q->where('title', 'like', $like)
                ->orWhereHas('ingredients', fn (Builder $i) => $i->where('name', 'like', $like));
        });
    }

    /**
     * Filter berdasarkan slug kategori.
     *
     * @param  Builder<Recipe>  $query
     */
    public function scopeInCategory(Builder $query, ?string $categorySlug): void
    {
        if (blank($categorySlug)) {
            return;
        }

        $query->whereHas('category', fn (Builder $q) => $q->where('slug', $categorySlug));
    }

    /**
     * Filter waktu masak, nilai sesuai COOKING_TIME_FILTERS.
     *
     * @param  Builder<Recipe>  $query
     */
    public function scopeCookingTime(Builder $query, ?string $range): void
    {
        match ($range) {
            '15' => $query->where('cooking_time', '<=', 15),
            '30' => $query->where('cooking_time', '<=', 30),
            '60' => $query->where('cooking_time', '<=', 60),
            'lama' => $query->where('cooking_time', '>', 60),
            default => null,
        };
    }

    /**
     * Urutkan: "terbaru" (default) atau "rating".
     * Rating diurutkan dengan subquery, jadi tidak bergantung pada withAvg().
     *
     * @param  Builder<Recipe>  $query
     */
    public function scopeSortBy(Builder $query, ?string $sort): void
    {
        if ($sort === 'rating') {
            $query->orderByDesc(
                Review::query()->selectRaw('AVG(rating)')->whereColumn('recipe_id', 'recipes.id')
            )->orderByDesc(
                Review::query()->selectRaw('COUNT(*)')->whereColumn('recipe_id', 'recipes.id')
            );
        }

        $query->latest()->orderByDesc('id');
    }

    /**
     * Resep populer = rating tertinggi, lalu ulasan terbanyak.
     *
     * @param  Builder<Recipe>  $query
     */
    public function scopePopular(Builder $query): void
    {
        $query->sortBy('rating');
    }

    /**
     * Resep lain dari kategori yang sama (untuk bagian "Resep serupa").
     *
     * @param  Builder<Recipe>  $query
     */
    public function scopeRelatedTo(Builder $query, Recipe $recipe): void
    {
        $query->where('category_id', $recipe->category_id)
            ->whereKeyNot($recipe->getKey());
    }

    /**
     * Gabungan semua filter dari query string halaman daftar resep.
     * Contoh: /resep?q=ayam&kategori=sup-soto&waktu=30&urut=rating
     *
     * @param  Builder<Recipe>  $query
     * @param  array{q?: string|null, kategori?: string|null, waktu?: string|null, urut?: string|null}  $filters
     */
    public function scopeFilter(Builder $query, array $filters): void
    {
        $query->search($filters['q'] ?? null)
            ->inCategory($filters['kategori'] ?? null)
            ->cookingTime($filters['waktu'] ?? null)
            ->sortBy($filters['urut'] ?? null);
    }

    // ------------------------------------------------------------------
    // Accessor
    // ------------------------------------------------------------------

    /**
     * URL foto resep, atau gambar placeholder bila belum ada foto.
     *
     * @return Attribute<string, never>
     */
    protected function imageUrl(): Attribute
    {
        return Attribute::get(fn (): string => $this->image
            ? Storage::disk('public')->url($this->image)
            : asset('images/recipe-placeholder.svg'));
    }

    /**
     * Rata-rata rating dibulatkan 1 desimal (butuh withAvg / withStats).
     *
     * @return Attribute<float, never>
     */
    protected function averageRating(): Attribute
    {
        return Attribute::get(fn (): float => round((float) ($this->reviews_avg_rating ?? 0), 1));
    }

    /**
     * 45 -> "45 menit", 90 -> "1 jam 30 menit", 120 -> "2 jam".
     *
     * @return Attribute<string, never>
     */
    protected function cookingTimeLabel(): Attribute
    {
        return Attribute::get(fn (): string => self::formatDuration($this->cooking_time));
    }

    /**
     * Potongan deskripsi untuk kartu resep.
     *
     * @return Attribute<string, never>
     */
    protected function excerpt(): Attribute
    {
        return Attribute::get(fn (): string => Str::limit($this->description, 110));
    }

    // ------------------------------------------------------------------
    // Helper
    // ------------------------------------------------------------------

    /**
     * Ubah menit menjadi teks: 45 -> "45 menit", 90 -> "1 jam 30 menit".
     */
    public static function formatDuration(int $totalMinutes): string
    {
        $hours = intdiv($totalMinutes, 60);
        $minutes = $totalMinutes % 60;

        return match (true) {
            $hours === 0 => "{$minutes} menit",
            $minutes === 0 => "{$hours} jam",
            default => "{$hours} jam {$minutes} menit",
        };
    }

    /**
     * Jumlah ulasan per bintang: [5 => 3, 4 => 1, 3 => 0, 2 => 0, 1 => 0].
     * Memakai relasi reviews yang SUDAH dimuat (loadForDetail), jadi tanpa query tambahan.
     *
     * @return array<int, int>
     */
    public function ratingBreakdown(): array
    {
        $breakdown = [];

        foreach ([5, 4, 3, 2, 1] as $star) {
            $breakdown[$star] = $this->reviews->where('rating', $star)->count();
        }

        return $breakdown;
    }

    /**
     * Data bahan untuk pengatur porsi (Alpine.js). Butuh relasi ingredients sudah dimuat.
     * "label" = takaran asli yang sudah diformat (dipakai saat porsi = porsi asli).
     *
     * @return list<array{name: string, unit: string|null, quantity: float|null, label: string|null}>
     */
    public function scalableIngredients(): array
    {
        return array_values($this->ingredients->map(fn (Ingredient $ingredient): array => [
            'name' => $ingredient->name,
            'unit' => $ingredient->unit,
            'quantity' => $ingredient->quantity === null ? null : (float) $ingredient->quantity,
            'label' => $ingredient->quantity_label,
        ])->all());
    }

    /**
     * Data langkah untuk Mode Memasak (Alpine.js). Butuh relasi steps sudah dimuat.
     *
     * @return list<array{number: int, instruction: string, timer_minutes: int|null}>
     */
    public function cookingSteps(): array
    {
        return array_values($this->steps->values()->map(fn (Step $step, int $index): array => [
            'number' => $index + 1,
            'instruction' => $step->instruction,
            'timer_minutes' => $step->hasTimer() ? $step->timer_minutes : null,
        ])->all());
    }

    /**
     * Data awal untuk form bertahap (Alpine.js) di halaman buat/ubah resep.
     * Semua nilai berupa string karena isi <input> HTML memang selalu string.
     *
     * @return array{
     *     title: string, category_id: string, description: string, cooking_time: string,
     *     servings: string, difficulty: string, image_url: string|null,
     *     ingredients: list<array{name: string, quantity: string, unit: string}>,
     *     steps: list<array{instruction: string, timer_minutes: string}>
     * }
     */
    public function toFormState(): array
    {
        $emptyIngredient = ['name' => '', 'quantity' => '', 'unit' => ''];
        $emptyStep = ['instruction' => '', 'timer_minutes' => ''];

        // Resep baru: nilai default + satu baris bahan & langkah kosong.
        if (! $this->exists) {
            return [
                'title' => '',
                'category_id' => '',
                'description' => '',
                'cooking_time' => '30',
                'servings' => '2',
                'difficulty' => Difficulty::Mudah->value,
                'image_url' => null,
                'ingredients' => [$emptyIngredient],
                'steps' => [$emptyStep],
            ];
        }

        // Resep lama: isi dari database.
        $ingredients = array_values($this->ingredients->map(fn (Ingredient $ingredient): array => [
            'name' => $ingredient->name,
            // "1.50" -> "1.5", "250.00" -> "250"
            'quantity' => $ingredient->quantity === null ? '' : (string) (float) $ingredient->quantity,
            'unit' => $ingredient->unit ?? '',
        ])->all());

        $steps = array_values($this->steps->map(fn (Step $step): array => [
            'instruction' => $step->instruction,
            'timer_minutes' => $step->timer_minutes === null ? '' : (string) $step->timer_minutes,
        ])->all());

        return [
            'title' => $this->title,
            'category_id' => (string) $this->category_id,
            'description' => $this->description,
            'cooking_time' => (string) $this->cooking_time,
            'servings' => (string) $this->servings,
            'difficulty' => $this->difficulty->value,
            'image_url' => $this->image ? $this->image_url : null,
            'ingredients' => $ingredients !== [] ? $ingredients : [$emptyIngredient],
            'steps' => $steps !== [] ? $steps : [$emptyStep],
        ];
    }

    /**
     * Muat semua data untuk halaman detail dalam sekali jalan (mencegah N+1).
     */
    public function loadForDetail(?User $viewer = null): static
    {
        $this->loadMissing([
            'category',
            'user:id,name,username',
            'ingredients',
            'steps',
            'reviews' => fn (HasMany $q) => $q->with('user:id,name,username')->latest(),
        ])->loadAvg('reviews', 'rating')
            ->loadCount(['reviews', 'favoritedBy']);

        if ($viewer !== null) {
            $this->setAttribute(
                'is_favorited',
                $this->favoritedBy()->whereKey($viewer->getKey())->exists(),
            );
        }

        return $this;
    }
}
