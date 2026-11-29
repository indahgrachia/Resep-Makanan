<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Category;
use App\Models\Recipe;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class RecipeSeeder extends Seeder
{
    /**
     * 20 resep lengkap (bahan + langkah), lalu ulasan dan favorit acak.
     */
    public function run(): void
    {
        /**
         * File data mengembalikan array dengan bentuk berikut:
         *
         * @var list<array{
         *     category: string,
         *     title: string,
         *     description: string,
         *     cooking_time: int,
         *     servings: int,
         *     difficulty: string,
         *     ingredients: list<array{0: float|int|null, 1: string|null, 2: string}>,
         *     steps: list<array{0: string, 1: int|null}>
         * }> $recipes
         */
        $recipes = require database_path('seeders/data/recipes.php');

        $categories = Category::query()->pluck('id', 'name');
        $authors = User::query()->where('role', Role::User)->get();
        $allUsers = User::query()->get();

        foreach ($recipes as $index => $data) {
            DB::transaction(function () use ($data, $index, $categories, $authors, $allUsers): void {
                /** @var User $author */
                $author = $authors[$index % $authors->count()];

                // Sebar tanggal agar urutan "terbaru" terlihat bervariasi.
                $createdAt = now()->subDays(40 - ($index * 2))->subHours(fake()->numberBetween(0, 20));

                $recipe = $author->recipes()->create([
                    'category_id' => $categories[$data['category']],
                    'title' => $data['title'],
                    'description' => $data['description'],
                    'cooking_time' => $data['cooking_time'],
                    'servings' => $data['servings'],
                    'difficulty' => $data['difficulty'],
                ]);

                $recipe->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->saveQuietly();

                $recipe->ingredients()->createMany(
                    collect($data['ingredients'])->map(fn (array $item, int $i): array => [
                        'quantity' => $item[0],
                        'unit' => $item[1],
                        'name' => $item[2],
                        'order' => $i + 1,
                    ])->all(),
                );

                $recipe->steps()->createMany(
                    collect($data['steps'])->map(fn (array $item, int $i): array => [
                        'instruction' => $item[0],
                        'timer_minutes' => $item[1],
                        'order' => $i + 1,
                    ])->all(),
                );

                $this->seedReviewsAndFavorites($recipe, $allUsers->except([$author->id]));
            });
        }
    }

    /**
     * @param  Collection<int, User>  $candidates  user selain penulis resep
     */
    private function seedReviewsAndFavorites(Recipe $recipe, Collection $candidates): void
    {
        $reviewers = $candidates->random(fake()->numberBetween(0, min(4, $candidates->count())));

        foreach ($reviewers as $reviewer) {
            Review::factory()
                ->for($recipe)
                ->for($reviewer)
                ->create(['created_at' => $recipe->created_at->addDays(fake()->numberBetween(1, 5))]);
        }

        $fans = $candidates->random(fake()->numberBetween(0, min(3, $candidates->count())));

        $recipe->favoritedBy()->attach($fans->pluck('id')->all());
    }
}
