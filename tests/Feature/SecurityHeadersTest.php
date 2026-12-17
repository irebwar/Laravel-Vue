<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    public function test_responses_include_hardened_security_headers(): void
    {
        foreach (['/', '/api/public/posts'] as $uri) {
            $response = $this->get($uri);

            $response->assertOk()
                ->assertHeader('X-Content-Type-Options', 'nosniff')
                ->assertHeader('X-Frame-Options', 'DENY')
                ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
                ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()')
                ->assertHeader('X-XSS-Protection', '0');
        }
    }

    public function test_api_returns_html_characters_as_json_data_without_html_rendering(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        $payload = '<script>alert("xss")</script>';

        $create = $this->postJson('/api/admin/posts', [
            'title' => $payload,
            'status' => 'published',
            'content' => 'Safe JSON serialization test.',
        ])->assertCreated();

        $slug = $create->json('data.slug');

        $this->getJson("/api/public/posts/{$slug}")
            ->assertOk()
            ->assertHeader('Content-Type', 'application/json')
            ->assertJsonPath('data.title', $payload);
    }
}
