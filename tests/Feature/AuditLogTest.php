<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_creating_and_updating_post_status_records_audit_logs(): void
    {
        $admin = User::factory()->admin()->create();
        $category = Category::factory()->create();

        $this->actingAs($admin);

        $createResponse = $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.42'])
            ->postJson('/api/admin/posts', [
                'title' => 'Audited Article',
                'category_id' => $category->id,
                'status' => 'draft',
                'content' => 'Initial draft body.',
            ])
            ->assertCreated();

        $postId = $createResponse->json('data.id');

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'post.created',
            'auditable_type' => Post::class,
            'auditable_id' => $postId,
            'ip_address' => '203.0.113.42',
        ]);

        $this->putJson("/api/admin/posts/{$postId}", [
            'title' => 'Audited Article',
            'category_id' => $category->id,
            'status' => 'published',
            'content' => 'Published body.',
        ])->assertOk();

        $statusLog = AuditLog::query()->where('action', 'post.status_changed')->first();
        $this->assertNotNull($statusLog);
        $this->assertSame('draft', $statusLog->old_values['status']);
        $this->assertSame('published', $statusLog->new_values['status']);
    }

    public function test_deleting_post_and_category_creates_audit_trail(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        $cat = $this->postJson('/api/admin/categories', [
            'name' => 'Security',
            'color' => '#10b981',
        ])->assertCreated();
        $categoryId = $cat->json('data.id');

        $post = $this->postJson('/api/admin/posts', [
            'title' => 'Post to Delete',
            'category_id' => $categoryId,
            'status' => 'published',
            'content' => 'Body text.',
        ])->assertCreated();
        $postId = $post->json('data.id');

        $this->deleteJson("/api/admin/posts/{$postId}")->assertOk();
        $this->deleteJson("/api/admin/categories/{$categoryId}")->assertOk();

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'post.deleted',
            'auditable_id' => $postId,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'category.deleted',
            'auditable_id' => $categoryId,
        ]);
    }

    public function test_audit_log_model_is_append_only_and_rejects_updates(): void
    {
        $admin = User::factory()->admin()->create();
        $post = Post::factory()->create(['user_id' => $admin->id]);

        $log = AuditLog::query()->create([
            'user_id' => $admin->id,
            'action' => 'post.created',
            'auditable_type' => Post::class,
            'auditable_id' => $post->id,
            'new_values' => ['title' => $post->title],
            'ip_address' => '127.0.0.1',
            'created_at' => now(),
        ]);

        $this->expectException(LogicException::class);
        $log->update(['action' => 'tampered']);
    }

    public function test_audit_log_model_rejects_deletes(): void
    {
        $admin = User::factory()->admin()->create();
        $post = Post::factory()->create(['user_id' => $admin->id]);

        $log = AuditLog::query()->create([
            'user_id' => $admin->id,
            'action' => 'post.created',
            'auditable_type' => Post::class,
            'auditable_id' => $post->id,
            'ip_address' => '127.0.0.1',
            'created_at' => now(),
        ]);

        $this->expectException(LogicException::class);
        $log->delete();
    }

    public function test_admin_can_list_and_filter_audit_logs(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        $this->postJson('/api/admin/categories', [
            'name' => 'Filterable Cat',
            'color' => '#4f46e5',
        ])->assertCreated();

        $this->postJson('/api/admin/posts', [
            'title' => 'Filterable Post',
            'status' => 'draft',
            'content' => 'Content.',
        ])->assertCreated();

        $this->getJson('/api/admin/audit-logs?action=category.created')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.action', 'category.created')
            ->assertJsonPath('data.0.auditable_type', 'Category');

        $this->getJson('/api/admin/audit-logs?entity=Post')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.action', 'post.created');
    }
}
