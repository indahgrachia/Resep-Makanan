<?php

namespace App\Models;

use Database\Factories\StepFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $recipe_id
 * @property int $order
 * @property string $instruction
 * @property int|null $timer_minutes
 */
class Step extends Model
{
    /** @use HasFactory<StepFactory> */
    use HasFactory;

    /** Tabel steps tidak punya created_at / updated_at. */
    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'order',
        'instruction',
        'timer_minutes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'order' => 'integer',
            'timer_minutes' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Recipe, $this>
     */
    public function recipe(): BelongsTo
    {
        return $this->belongsTo(Recipe::class);
    }

    public function hasTimer(): bool
    {
        return $this->timer_minutes !== null && $this->timer_minutes > 0;
    }
}
