<?php

namespace Database\Factories;

use App\Models\Recipe;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Review>
 */
class ReviewFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'recipe_id' => Recipe::factory(),
            'rating' => fake()->randomElement([3, 4, 4, 5, 5, 5]),
            'comment' => fake()->boolean(80)
                ? fake()->randomElement([
                    'Enak banget, keluarga suka semua!',
                    'Bumbunya pas, mudah diikuti.',
                    'Saya kurangi cabainya, tetap mantap.',
                    'Langkahnya jelas, hasilnya mirip di foto.',
                    'Lumayan, lain kali mau tambah garam sedikit.',
                    'Jadi menu andalan di rumah sekarang.',
                ])
                : null,
        ];
    }
}
