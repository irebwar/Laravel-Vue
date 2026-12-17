<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ValidationAndIntegrityTest extends TestCase
{
    use RefreshDatabase;

    public function test_post_validation_rejects_invalid_and_oversized_payloads(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        $this->postJson('/api/admin/posts', [
            'title' => '',
            'status' => 'archived',
            'content' => str_repeat('a', 50001),
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['title', 'status', 'content']);
    }

    public function test_category_validation_rejects_invalid_color_and_duplicate_names(): void
    {
        $admin = User::factory()->admin()->create();
        Category::factory()->create(['name' => 'Existing Topic', 'slug' => 'existing-topic']);

        $this->actingAs($admin);

        $this->postJson('/api/admin/categories', [
            'name' => 'Existing Topic',
            'color' => 'not-a-hex',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'color']);
    }

    public function test_public_search_validates_length_and_escapes_like_wildcards(): void
    {
        $admin = User::factory()->admin()->create();
        Post::factory()->published()->create([
            'user_id' => $admin->id,
            'title' => 'Normal Laravel Post',
            'content' => 'Nothing special here.',
        ]);

        // Over 100 chars -> 422
        $tooLong = str_repeat('a', 101);
        $this->getJson("/api/public/posts?search={$tooLong}")
            ->assertUnprocessable()
            ->assertJsonValidationErrors('search');

        // Wildcard '%' must not match arbitrary posts
        $this->getJson('/api/public/posts?search='.urlencode('%'))
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_duplicate_post_titles_generate_unique_incremented_slugs(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        $first = $this->postJson('/api/admin/posts', [
            'title' => 'Identical Title',
            'status' => 'published',
            'content' => 'First body.',
        ])->assertCreated();

        $second = $this->postJson('/api/admin/posts', [
            'title' => 'Identical Title',
            'status' => 'published',
            'content' => 'Second body.',
        ])->assertCreated();

        $third = $this->postJson('/api/admin/posts', [
            'title' => 'Identical Title',
            'status' => 'published',
            'content' => 'Third body.',
        ])->assertCreated();

        $this->assertSame('identical-title', $first->json('data.slug'));
        $this->assertSame('identical-title-2', $second->json('data.slug'));
        $this->assertSame('identical-title-3', $third->json('data.slug'));
    }

    public function test_deleting_category_nullifies_post_category_id(): void
    {
        $admin = User::factory()->admin()->create();
        $category = Category::factory()->create();
        $post = Post::factory()->published()->create([
            'user_id' => $admin->id,
            'category_id' => $category->id,
        ]);

        $this->actingAs($admin);
        $this->deleteJson("/api/admin/categories/{$category->id}")->assertOk();

        $this->assertDatabaseHas('posts', [
            'id' => $post->id,
            'category_id' => null,
        ]);
    }

    public function test_repeated_views_from_same_client_respect_cooldown(): void
    {
        $admin = User::factory()->admin()->create();
        $post = Post::factory()->published()->create([
            'user_id' => $admin->id,
            'views' => 5,
        ]);

        $headers = ['User-Agent' => 'TestBrowser/1.0'];

        $this->withHeaders($headers)
            ->getJson("/api/public/posts/{$post->slug}")
            ->assertOk()
            ->assertJsonPath('data.views', 6);

        // Second hit within cooldown window does not inflate views
        $this->withHeaders($headers)
            ->getJson("/api/public/posts/{$post->slug}")
            ->assertOk()
            ->assertJsonPath('data.views', 6);

        $this->assertDatabaseHas('posts', [
            'id' => $post->id,
            'views' => 6,
        ]);
    }
}
