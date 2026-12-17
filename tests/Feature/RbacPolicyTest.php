<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RbacPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_viewer_cannot_access_any_management_endpoint(): void
    {
        $viewer = User::factory()->viewer()->create();
        $this->actingAs($viewer);

        $this->getJson('/api/admin/stats')->assertForbidden();
        $this->getJson('/api/admin/posts')->assertForbidden();
        $this->getJson('/api/admin/categories')->assertForbidden();
        $this->getJson('/api/admin/users')->assertForbidden();
        $this->getJson('/api/admin/audit-logs')->assertForbidden();
    }

    public function test_editor_can_manage_own_posts_only(): void
    {
        $editor = User::factory()->editor()->create();
        $otherAuthor = User::factory()->admin()->create();
        $category = Category::factory()->create();

        $ownPost = Post::factory()->draft()->create([
            'user_id' => $editor->id,
            'category_id' => $category->id,
        ]);

        $othersPost = Post::factory()->published()->create([
            'user_id' => $otherAuthor->id,
            'category_id' => $category->id,
        ]);

        $this->actingAs($editor);

        // Editor can create and edit/delete own post
        $this->postJson('/api/admin/posts', [
            'title' => 'Editor New Post',
            'category_id' => $category->id,
            'status' => 'published',
            'content' => 'Written by editor.',
        ])->assertCreated();

        $this->putJson("/api/admin/posts/{$ownPost->id}", [
            'title' => 'Editor Updated Own Post',
            'category_id' => $category->id,
            'status' => 'published',
            'content' => 'Updated own content.',
        ])->assertOk();

        // Editor cannot update or delete another user's post
        $this->putJson("/api/admin/posts/{$othersPost->id}", [
            'title' => 'Hijacked Title',
            'category_id' => $category->id,
            'status' => 'draft',
            'content' => 'Attempted hijack.',
        ])->assertForbidden();

        $this->deleteJson("/api/admin/posts/{$othersPost->id}")->assertForbidden();
        $this->deleteJson("/api/admin/posts/{$ownPost->id}")->assertOk();
    }

    public function test_editor_can_read_categories_but_cannot_mutate_categories(): void
    {
        $editor = User::factory()->editor()->create();
        $category = Category::factory()->create();

        $this->actingAs($editor);

        $this->getJson('/api/admin/categories')->assertOk();

        $this->postJson('/api/admin/categories', [
            'name' => 'Unauthorized Category',
            'color' => '#4f46e5',
        ])->assertForbidden();

        $this->putJson("/api/admin/categories/{$category->id}", [
            'name' => 'Renamed Category',
            'color' => '#4f46e5',
        ])->assertForbidden();

        $this->deleteJson("/api/admin/categories/{$category->id}")->assertForbidden();
    }

    public function test_editor_cannot_access_users_or_audit_logs(): void
    {
        $editor = User::factory()->editor()->create();
        $target = User::factory()->viewer()->create();

        $this->actingAs($editor);

        $this->getJson('/api/admin/users')->assertForbidden();
        $this->patchJson("/api/admin/users/{$target->id}/role", ['role' => 'editor'])->assertForbidden();
        $this->deleteJson("/api/admin/users/{$target->id}")->assertForbidden();
        $this->getJson('/api/admin/audit-logs')->assertForbidden();
    }

    public function test_admin_can_promote_and_demote_other_users(): void
    {
        $admin = User::factory()->admin()->create();
        $viewer = User::factory()->viewer()->create();

        $this->actingAs($admin);

        $this->patchJson("/api/admin/users/{$viewer->id}/role", [
            'role' => UserRole::Editor->value,
        ])
            ->assertOk()
            ->assertJsonPath('data.role', 'editor');

        $this->assertDatabaseHas('users', [
            'id' => $viewer->id,
            'role' => 'editor',
            'is_admin' => false,
        ]);
    }

    public function test_last_remaining_admin_cannot_be_demoted(): void
    {
        $lastAdmin = User::factory()->admin()->create();

        $this->actingAs($lastAdmin);

        $this->patchJson("/api/admin/users/{$lastAdmin->id}/role", [
            'role' => UserRole::Editor->value,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('role');

        $this->assertDatabaseHas('users', [
            'id' => $lastAdmin->id,
            'role' => 'admin',
            'is_admin' => true,
        ]);
    }

    public function test_admin_cannot_delete_self_or_last_admin_but_can_delete_viewer(): void
    {
        $admin = User::factory()->admin()->create();
        $viewer = User::factory()->viewer()->create();

        $this->actingAs($admin);

        $this->deleteJson("/api/admin/users/{$admin->id}")->assertForbidden();
        $this->deleteJson("/api/admin/users/{$viewer->id}")->assertOk();

        $this->assertDatabaseMissing('users', ['id' => $viewer->id]);
    }
}
