<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicViewTest extends TestCase
{
    use RefreshDatabase;

    public function test_spa_routes_render_successfully(): void
    {
        $this->get('/')->assertOk()->assertSee('<div id="app">', false);
        $this->get('/admin')->assertOk()->assertSee('<div id="app">', false);
    }

    public function test_public_posts_endpoint_returns_only_published_posts(): void
    {
        $admin = User::factory()->admin()->create();
        $category = Category::factory()->create(['name' => 'Laravel', 'slug' => 'laravel']);

        $published = Post::factory()->published()->create([
            'user_id' => $admin->id,
            'category_id' => $category->id,
            'title' => 'Published Laravel Guide',
        ]);

        Post::factory()->draft()->create([
            'user_id' => $admin->id,
            'category_id' => $category->id,
            'title' => 'Hidden Draft Article',
        ]);

        $response = $this->getJson('/api/public/posts');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $published->id)
            ->assertJsonPath('data.0.title', 'Published Laravel Guide');
    }

    public function test_public_posts_can_be_filtered_by_search_and_category(): void
    {
        $admin = User::factory()->admin()->create();
        $vueCat = Category::factory()->create(['name' => 'Vue 3', 'slug' => 'vue-3']);
        $sqlCat = Category::factory()->create(['name' => 'MySQL', 'slug' => 'mysql']);

        Post::factory()->published()->create([
            'user_id' => $admin->id,
            'category_id' => $vueCat->id,
            'title' => 'Vue Composition API',
        ]);

        Post::factory()->published()->create([
            'user_id' => $admin->id,
            'category_id' => $sqlCat->id,
            'title' => 'MySQL Indexing Guide',
        ]);

        $this->getJson('/api/public/posts?category=vue-3')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Vue Composition API');

        $this->getJson('/api/public/posts?search=Indexing')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'MySQL Indexing Guide');
    }

    public function test_viewing_a_published_post_increments_views_and_draft_returns_404(): void
    {
        $admin = User::factory()->admin()->create();
        $published = Post::factory()->published()->create([
            'user_id' => $admin->id,
            'views' => 10,
        ]);
        $draft = Post::factory()->draft()->create([
            'user_id' => $admin->id,
        ]);

        $this->getJson("/api/public/posts/{$published->slug}")
            ->assertOk()
            ->assertJsonPath('data.views', 11);

        $this->assertDatabaseHas('posts', [
            'id' => $published->id,
            'views' => 11,
        ]);

        $this->getJson("/api/public/posts/{$draft->slug}")->assertNotFound();
    }
}
