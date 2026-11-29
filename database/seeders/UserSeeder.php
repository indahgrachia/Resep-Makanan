<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * 1 admin + 1 user demo + 5 user acak. Semua password: "password".
     */
    public function run(): void
    {
        User::factory()->admin()->create([
            'name' => 'Admin Dapur',
            'username' => 'admin',
            'email' => 'admin@resepmasakan.test',
        ]);

        User::factory()->create([
            'name' => 'Sari Wulandari',
            'username' => 'sari',
            'email' => 'user@resepmasakan.test',
        ]);

        User::factory()->count(5)->create();
    }
}
