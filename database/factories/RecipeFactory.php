<?php

namespace Database\Factories;

use App\Enums\Difficulty;
use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Recipe;
use App\Models\Step;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\Sequence;

/**
 * @extends Factory<Recipe>
 */
class RecipeFactory extends Factory
{
    /**
     * Slug tidak perlu diisi: dibuat otomatis oleh model.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $dish = fake()->randomElement([
            'Nasi Goreng', 'Ayam Bakar', 'Sayur Asem', 'Tumis Kangkung',
            'Pisang Goreng', 'Sop Ayam', 'Tahu Isi', 'Bubur Kacang Hijau',
        ]);
        $style = fake()->randomElement(['Spesial', 'Rumahan', 'Kampung', 'Pedas', 'Praktis', 'ala Ibu']);

        return [
            'user_id' => User::factory(),
            'category_id' => Category::factory(),
            'title' => "{$dish} {$style}",
            'description' => fake()->paragraph(3),
            'image' => null,
            'cooking_time' => fake()->randomElement([10, 15, 20, 30, 45, 60, 90, 120]),
            'servings' => fake()->numberBetween(1, 6),
            'difficulty' => fake()->randomElement(Difficulty::cases()),
        ];
    }

    /**
     * Resep lengkap dengan bahan dan langkah (urutan 1, 2, 3, ...).
     */
    public function complete(int $ingredients = 5, int $steps = 4): static
    {
        return $this
            ->has(
                Ingredient::factory()
                    ->count($ingredients)
                    ->state(new Sequence(fn (Sequence $sequence): array => ['order' => $sequence->index + 1])),
            )
            ->has(
                Step::factory()
                    ->count($steps)
                    ->state(new Sequence(fn (Sequence $sequence): array => ['order' => $sequence->index + 1])),
            );
    }
}
