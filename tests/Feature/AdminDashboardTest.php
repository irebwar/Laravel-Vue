<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_and_non_admin_cannot_access_admin_endpoints(): void
    {
        $this->getJson('/api/admin/stats')->assertUnauthorized();

        $regularUser = User::factory()->create(['is_admin' => false]);

        $this->actingAs($regularUser)
            ->getJson('/api/admin/stats')
            ->assertForbidden();
    }

    public function test_admin_can_login_and_logout(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'admin@example.com',
            'password' => 'secret123',
        ]);

        $this->postJson('/api/auth/login', [
            'email' => 'admin@example.com',
            'password' => 'secret123',
        ])
            ->assertOk()
            ->assertJsonPath('user.id', $admin->id)
            ->assertJsonPath('user.is_admin', true);

        $this->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('user.email', 'admin@example.com');

        $this->postJson('/api/auth/logout')->assertOk();

        $this->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('user', null);
    }

    public function test_non_admin_is_rejected_on_admin_login(): void
    {
        User::factory()->create([
            'email' => 'member@example.com',
            'password' => 'secret123',
            'is_admin' => false,
        ]);

        $this->postJson('/api/auth/login', [
            'email' => 'member@example.com',
            'password' => 'secret123',
        ])->assertForbidden();
    }

    public function test_admin_can_view_stats_and_crud_posts_and_categories(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        // Create category
        $catResponse = $this->postJson('/api/admin/categories', [
            'name' => 'Backend Engineering',
            'color' => '#4f46e5',
            'description' => 'Laravel & SQL guides',
        ])->assertCreated();

        $categoryId = $catResponse->json('data.id');

        // Create post
        $postResponse = $this->postJson('/api/admin/posts', [
            'title' => 'First Admin Post',
            'category_id' => $categoryId,
            'status' => 'published',
            'content' => 'Full body content for testing CRUD.',
        ])->assertCreated();

        $postId = $postResponse->json('data.id');

        // Dashboard stats
        $this->getJson('/api/admin/stats')
            ->assertOk()
            ->assertJsonPath('stats.total_posts', 1)
            ->assertJsonPath('stats.published_posts', 1)
            ->assertJsonPath('stats.total_categories', 1);

        // Update post to draft
        $this->putJson("/api/admin/posts/{$postId}", [
            'title' => 'Updated Admin Post',
            'category_id' => $categoryId,
            'status' => 'draft',
            'content' => 'Updated body content.',
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'draft');

        // Delete post & category
        $this->deleteJson("/api/admin/posts/{$postId}")->assertOk();
        $this->deleteJson("/api/admin/categories/{$categoryId}")->assertOk();

        $this->assertDatabaseCount('posts', 0);
        $this->assertDatabaseCount('categories', 0);
    }
}
