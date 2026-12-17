<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAndRateLimitTest extends TestCase
{
    use RefreshDatabase;

    public function test_editor_can_login_to_panel_and_fetch_profile(): void
    {
        $editor = User::factory()->editor()->create([
            'email' => 'editor@example.com',
            'password' => 'secret123',
        ]);

        $this->postJson('/api/auth/login', [
            'email' => 'editor@example.com',
            'password' => 'secret123',
        ])
            ->assertOk()
            ->assertJsonPath('user.id', $editor->id)
            ->assertJsonPath('user.role', 'editor')
            ->assertJsonPath('user.can_access_panel', true)
            ->assertJsonPath('user.is_admin', false);
    }

    public function test_viewer_is_rejected_from_panel_login_with_403(): void
    {
        User::factory()->viewer()->create([
            'email' => 'viewer@example.com',
            'password' => 'secret123',
        ]);

        $this->postJson('/api/auth/login', [
            'email' => 'viewer@example.com',
            'password' => 'secret123',
        ])->assertForbidden();

        $this->assertGuest();
    }

    public function test_invalid_credentials_return_422(): void
    {
        User::factory()->admin()->create([
            'email' => 'admin@example.com',
            'password' => 'correct-password',
        ]);

        $this->postJson('/api/auth/login', [
            'email' => 'admin@example.com',
            'password' => 'wrong-password',
        ])->assertUnprocessable();
    }

    public function test_login_endpoint_is_rate_limited_after_five_attempts(): void
    {
        User::factory()->admin()->create([
            'email' => 'locked@example.com',
            'password' => 'correct-password',
        ]);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->postJson('/api/auth/login', [
                'email' => 'locked@example.com',
                'password' => 'bad-password',
            ])->assertUnprocessable();
        }

        $this->postJson('/api/auth/login', [
            'email' => 'locked@example.com',
            'password' => 'bad-password',
        ])->assertTooManyRequests();
    }

    public function test_public_api_enforces_rate_limiting(): void
    {
        for ($i = 0; $i < 60; $i++) {
            $this->getJson('/api/public/categories')->assertOk();
        }

        $this->getJson('/api/public/categories')->assertTooManyRequests();
    }

    public function test_login_and_logout_regenerate_session_id(): void
    {
        User::factory()->admin()->create([
            'email' => 'session@example.com',
            'password' => 'secret123',
        ]);

        $this->get('/')->assertOk();
        $initialSessionId = session()->getId();

        $this->postJson('/api/auth/login', [
            'email' => 'session@example.com',
            'password' => 'secret123',
        ])->assertOk();

        $afterLoginSessionId = session()->getId();
        $this->assertNotSame($initialSessionId, $afterLoginSessionId);

        $this->postJson('/api/auth/logout')->assertOk();
        $this->assertNotSame($afterLoginSessionId, session()->getId());
    }
}
