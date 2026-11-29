<?php

namespace App\Models;

use Database\Factories\IngredientFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $recipe_id
 * @property string $name
 * @property string|null $quantity
 * @property string|null $unit
 * @property int $order
 * @property-read string|null $quantity_label
 * @property-read string $display_text
 */
class Ingredient extends Model
{
    /** @use HasFactory<IngredientFactory> */
    use HasFactory;

    /** Tabel ingredients tidak punya created_at / updated_at. */
    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'quantity',
        'unit',
        'order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Recipe, $this>
     */
    public function recipe(): BelongsTo
    {
        return $this->belongsTo(Recipe::class);
    }

    /**
     * "1.50" -> "1½", "0.25" -> "¼", "250.00" -> "250", "1.20" -> "1,2".
     * Null bila takaran kosong (mis. "garam secukupnya").
     *
     * @return Attribute<string|null, never>
     */
    protected function quantityLabel(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->quantity === null
            ? null
            : self::formatQuantity((float) $this->quantity));
    }

    /**
     * Teks lengkap: "250 gram Daging sapi" atau "Garam secukupnya".
     *
     * @return Attribute<string, never>
     */
    protected function displayText(): Attribute
    {
        return Attribute::get(function (): string {
            if ($this->quantity_label === null) {
                return trim("{$this->name} ".($this->unit ?? 'secukupnya'));
            }

            return trim("{$this->quantity_label} {$this->unit} {$this->name}");
        });
    }

    /**
     * Format angka takaran agar enak dibaca (pecahan umum memakai simbol).
     */
    public static function formatQuantity(float $value): string
    {
        $whole = (int) floor($value);
        $fraction = round($value - $whole, 2);

        $symbol = match ($fraction) {
            0.25 => '¼',
            0.5 => '½',
            0.75 => '¾',
            default => null,
        };

        if ($symbol !== null) {
            return $whole > 0 ? "{$whole}{$symbol}" : $symbol;
        }

        $formatted = number_format($value, 2, ',', '.');

        return rtrim(rtrim($formatted, '0'), ',');
    }
}
