<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Isi database dengan data contoh.
     *
     * Catatan: trait WithoutModelEvents sengaja TIDAK dipakai, karena slug
     * dibuat otomatis lewat event "saving" di model (HasUniqueSlug).
     */
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            CategorySeeder::class,
            RecipeSeeder::class,
        ]);
    }
}
