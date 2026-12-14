<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Run order matters:
     *   1. KantinSeeder  → creates kantins first (MenuSeeder depends on kantin_id)
     *   2. MenuSeeder    → creates menus tied to kantins
     */
    public function run(): void
    {
        // Create default admin user
        User::firstOrCreate(
            ['email' => 'admin@ekantin.com'],
            [
                'name'     => 'Admin E-Kantin',
                'password' => Hash::make('password'),
            ]
        );

        // Seed data in dependency order
        $this->call([
            KantinSeeder::class,
            MenuSeeder::class,
            // Fase 16 — bobot hadiah Games Hub (idempoten).
            GameRewardSeeder::class,
        ]);
    }
}