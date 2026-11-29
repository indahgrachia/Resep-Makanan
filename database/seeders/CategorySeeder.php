<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Kategori resep. Slug dibuat otomatis dari nama.
     */
    public function run(): void
    {
        $categories = [
            ['name' => 'Makanan Utama', 'icon' => '🍛'],
            ['name' => 'Sup & Soto', 'icon' => '🍲'],
            ['name' => 'Gorengan & Camilan', 'icon' => '🍤'],
            ['name' => 'Kue & Dessert', 'icon' => '🍰'],
            ['name' => 'Minuman', 'icon' => '🥤'],
            ['name' => 'Sarapan', 'icon' => '🍳'],
            ['name' => 'Sayuran', 'icon' => '🥗'],
            ['name' => 'Sambal & Saus', 'icon' => '🌶️'],
        ];

        foreach ($categories as $category) {
            Category::create($category);
        }
    }
}
