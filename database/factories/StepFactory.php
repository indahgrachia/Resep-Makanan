<?php

namespace Database\Factories;

use App\Models\Recipe;
use App\Models\Step;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Step>
 */
class StepFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'recipe_id' => Recipe::factory(),
            'order' => 1,
            'instruction' => fake()->sentence(12),
            'timer_minutes' => fake()->boolean(40) ? fake()->randomElement([2, 5, 10, 15]) : null,
        ];
    }
}
