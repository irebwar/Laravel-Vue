<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Seeder;

class PostSeeder extends Seeder
{
    /**
     * Seed sample published and draft posts.
     */
    public function run(): void
    {
        $admin = User::query()->where('email', 'admin@example.com')->first()
            ?? User::factory()->admin()->create([
                'name' => 'Admin User',
                'email' => 'admin@example.com',
            ]);

        $categories = Category::query()->get()->keyBy('slug');

        $posts = [
            [
                'title' => 'Building a Full-Stack App with Laravel 13 and Vue 3',
                'slug' => 'building-full-stack-app-laravel-13-vue-3',
                'category' => 'laravel-backend',
                'status' => 'published',
                'views' => 342,
                'published_at' => now()->subDays(5),
                'excerpt' => 'How to pair Laravel 13 API routes, MySQL persistence, and a reactive Vue 3 SPA inside one clean repository.',
                'content' => "Combining Laravel 13 with Vue 3 gives you an expressive backend paired with a fast, component-driven frontend.\n\nBy keeping authentication stateful with Laravel's session cookies and CSRF protection, your SPA avoids token storage headaches while keeping endpoints clean and testable.\n\nIn this starter project, public visitors can browse published articles and filter by category, while administrators sign in to manage posts and categories from the Admin Dashboard.",
            ],
            [
                'title' => 'Designing Clean Composition API Stores in Vue 3',
                'slug' => 'designing-clean-composition-api-stores-vue-3',
                'category' => 'vue-frontend',
                'status' => 'published',
                'views' => 218,
                'published_at' => now()->subDays(3),
                'excerpt' => 'Lightweight reactive state management in Vue 3 using composables, computed properties, and typed API clients.',
                'content' => "Not every Vue 3 application needs a heavy state library on day one.\n\nWith reactive refs and focused composables, you can share authentication state, handle loading indicators, and keep views declarative and easy to maintain.\n\nCombine this with Vue Router navigation guards to protect admin routes cleanly before any protected view renders.",
            ],
            [
                'title' => 'MySQL Indexing Best Practices for Laravel Applications',
                'slug' => 'mysql-indexing-best-practices-laravel',
                'category' => 'databases-devops',
                'status' => 'published',
                'views' => 189,
                'published_at' => now()->subDays(2),
                'excerpt' => 'Practical tips on utf8mb4, foreign key indexes, status filtering, and keeping Eloquent queries fast.',
                'content' => "Database performance starts with thoughtful schema design.\n\nUsing utf8mb4_unicode_ci ensures full multilingual support including Kurdish, Arabic, and emoji characters. Indexing filter columns like status and published_at keeps public listing queries snappy as your content grows.\n\nAlways eager-load relationships with ->with(['category', 'author']) to prevent N+1 query bottlenecks.",
            ],
            [
                'title' => 'Welcome to Your New Content Portal',
                'slug' => 'welcome-to-your-new-content-portal',
                'category' => 'product-updates',
                'status' => 'published',
                'views' => 124,
                'published_at' => now()->subDay(),
                'excerpt' => 'Explore the public article reader and open the Admin Dashboard to create, edit, or publish new posts.',
                'content' => "Everything is wired up and connected to your local MySQL database.\n\nTry filtering posts by category on the home page, searching by keyword, or visiting /admin/login to sign in and publish a new article in real time.\n\nDraft articles stay hidden from the public view until you switch their status to Published.",
            ],
            [
                'title' => 'Upcoming Feature: Scheduled Publishing Workflow',
                'slug' => 'upcoming-feature-scheduled-publishing-workflow',
                'category' => 'product-updates',
                'status' => 'draft',
                'views' => 0,
                'published_at' => null,
                'excerpt' => 'Internal draft outlining how scheduled posts and editorial review states can extend this dashboard.',
                'content' => "This is a sample draft post visible only inside the Admin Dashboard.\n\nYou can edit it, test switching it to Published, or delete it right from the Posts Manager.",
            ],
        ];

        foreach ($posts as $item) {
            $categoryId = $categories->get($item['category'])?->id;

            Post::query()->updateOrCreate(
                ['slug' => $item['slug']],
                [
                    'user_id' => $admin->id,
                    'category_id' => $categoryId,
                    'title' => $item['title'],
                    'excerpt' => $item['excerpt'],
                    'content' => $item['content'],
                    'status' => $item['status'],
                    'views' => $item['views'],
                    'published_at' => $item['published_at'],
                ],
            );
        }
    }
}
