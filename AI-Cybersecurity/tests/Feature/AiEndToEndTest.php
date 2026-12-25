<?php

namespace Tests\Feature;

use App\Models\AiModelConfig;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiEndToEndTest extends TestCase
{
    use RefreshDatabase;

    protected function user(): User
    {
        return User::factory()->create(['is_admin' => true]);
    }

    protected function apiKey(): string
    {
        return 'sk-ant-test-key-12345';
    }

    protected function config(array $attrs = []): AiModelConfig
    {
        return AiModelConfig::create(array_merge([
            'name' => 'Test Model',
            'provider' => 'anthropic',
            'model' => 'claude-sonnet-4-20250514',
            'api_key' => $this->apiKey(),
            'max_tokens' => 4096,
            'temperature' => 0.7,
            'is_default' => true,
            'is_active' => true,
        ], $attrs));
    }

    public function test_guest_sees_the_welcome_splash_and_logo(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('aria-label="AgVosbAI welcome splash"', false)
            ->assertSee('/images/agvosbai.jpg', false)
            ->assertSee('Welcome to');
    }

    public function test_admin_creates_config_and_ai_returns_answer(): void
    {
        $admin = $this->user();
        Http::preventStrayRequests();
        Http::fake([
            'api.anthropic.com/v1/models*' => Http::response([
                'data' => [['id' => 'claude-sonnet-4-20250514']],
            ]),
        ]);

        // Admin creates config via API
        $response = $this->actingAs($admin)->postJson('/admin/configs', [
            'name' => 'Test Model',
            'provider' => 'anthropic',
            'model' => 'claude-sonnet-4-20250514',
            'api_key' => $this->apiKey(),
            'base_url' => 'https://api.anthropic.com',
            'max_tokens' => 4096,
            'temperature' => 0.7,
            'is_default' => true,
        ]);

        $response->assertStatus(200);
        $this->assertArrayHasKey('id', $response->json());

        // Verify default-config endpoint returns config without API key
        $defaultResponse = $this->actingAs($admin)->getJson('/api/ai/default-config');
        $defaultResponse->assertStatus(200);
        $this->assertArrayNotHasKey('api_key', $defaultResponse->json());

        // Verify generate endpoint returns answer
        Http::fake([
            'api.anthropic.com/*' => Http::response([
                'content' => [['text' => 'Firewalls filter traffic.']],
                'usage' => ['input_tokens' => 10, 'output_tokens' => 5],
            ], 200),
        ]);

        $generateResponse = $this->actingAs($admin)->postJson('/api/ai/generate', [
            'message' => 'What is a firewall?',
        ]);

        $generateResponse->assertStatus(200);
        $this->assertEquals('Firewalls filter traffic.', $generateResponse->json('content'));
    }

    public function test_stream_returns_frames_and_done(): void
    {
        $admin = $this->user();
        $this->config();

        // Fake SSE stream
        $sse = "event: message_start\ndata: {\"type\":\"message_start\"}\n\n";
        $sse .= "event: content_block_delta\ndata: {\"type\":\"content_block_delta\",\"delta\":{\"text\":\"Zero trust \"}}\n\n";
        $sse .= "event: content_block_delta\ndata: {\"type\":\"content_block_delta\",\"delta\":{\"text\":\"means verify every request.\"}}\n\n";
        $sse .= "event: message_stop\ndata: {\"type\":\"message_stop\"}\n\n";

        Http::fake([
            'api.anthropic.com/*' => Http::response($sse, 200, ['Content-Type' => 'text/event-stream']),
        ]);

        $response = $this->actingAs($admin)->post('/api/ai/stream', [
            'message' => 'Explain zero trust',
        ], ['Accept' => 'text/event-stream']);

        $response->assertStatus(200);
        $body = $response->streamedContent();

        $this->assertStringContainsString('Zero trust', $body);
        $this->assertStringContainsString('means verify every request.', $body);
        $this->assertStringContainsString('data: [DONE]', $body);
    }
}
