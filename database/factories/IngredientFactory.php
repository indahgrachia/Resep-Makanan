<?php

namespace Database\Factories;

use App\Models\Ingredient;
use App\Models\Recipe;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Ingredient>
 */
class IngredientFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $withQuantity = fake()->boolean(85);

        return [
            'recipe_id' => Recipe::factory(),
            'name' => fake()->randomElement([
                'Bawang merah', 'Bawang putih', 'Cabai merah', 'Tomat', 'Garam',
                'Gula pasir', 'Kecap manis', 'Minyak goreng', 'Daun salam', 'Serai',
            ]),
            'quantity' => $withQuantity ? fake()->randomElement([0.5, 1, 2, 3, 5, 100, 250]) : null,
            'unit' => $withQuantity ? fake()->randomElement(['siung', 'buah', 'sdm', 'sdt', 'gram', 'ml', 'lembar']) : null,
            'order' => 1,
        ];
    }
}
