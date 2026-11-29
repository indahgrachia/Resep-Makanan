<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    /**
     * Slug tidak perlu diisi: dibuat otomatis oleh model.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => ucfirst(fake()->unique()->word()).' '.fake()->word(),
            'icon' => fake()->randomElement(['🍛', '🍲', '🍤', '🍰', '🥤', '🍳', '🥗', '🌶️']),
        ];
    }
}
