<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\App;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database with demo users and sample content.
     */
    public function run(): void
    {
        if (App::isProduction()) {
            $this->command?->warn('Skipping demo seeders in production environment.');

            return;
        }

        // Demo accounts for local development and evaluation only.
        User::factory()->admin()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => 'password',
        ]);

        User::factory()->editor()->create([
            'name' => 'Editor User',
            'email' => 'editor@example.com',
            'password' => 'password',
        ]);

        User::factory()->viewer()->create([
            'name' => 'Viewer User',
            'email' => 'viewer@example.com',
            'password' => 'password',
        ]);

        $this->call([
            CategorySeeder::class,
            PostSeeder::class,
        ]);
    }
}
