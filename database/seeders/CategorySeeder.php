<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Seed default categories.
     */
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Laravel & Backend',
                'slug' => 'laravel-backend',
                'description' => 'Server-side architecture, Eloquent, APIs, and MySQL patterns.',
                'color' => '#ef4444',
            ],
            [
                'name' => 'Vue 3 & Frontend',
                'slug' => 'vue-frontend',
                'description' => 'Composition API, Vue Router, Tailwind CSS, and reactive UI design.',
                'color' => '#10b981',
            ],
            [
                'name' => 'Databases & DevOps',
                'slug' => 'databases-devops',
                'description' => 'MySQL tuning, indexing, migrations, and deployment workflows.',
                'color' => '#0ea5e9',
            ],
            [
                'name' => 'Product Updates',
                'slug' => 'product-updates',
                'description' => 'Release notes, roadmap highlights, and platform announcements.',
                'color' => '#6366f1',
            ],
        ];

        foreach ($categories as $category) {
            Category::query()->updateOrCreate(
                ['slug' => $category['slug']],
                $category,
            );
        }
    }
}
