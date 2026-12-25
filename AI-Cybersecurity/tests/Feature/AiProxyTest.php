<?php

namespace Tests\Feature;

use App\Models\AiModelConfig;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiProxyTest extends TestCase
{
    use RefreshDatabase;

    protected function user(): User
    {
        return User::factory()->create(['is_admin' => false]);
    }

    protected function config(array $attrs = []): AiModelConfig
    {
        return AiModelConfig::create(array_merge([
            'name' => 'Anthropic Test',
            'provider' => 'anthropic',
            'model' => 'claude-sonnet-4-20250514',
            'api_key' => 'sk-ant-secret',
            'max_tokens' => 1024,
            'temperature' => 0.7,
            'is_default' => true,
            'is_active' => true,
        ], $attrs));
    }

    public function test_generate_returns_anthropic_answer(): void
    {
        $this->config();

        Http::fake([
            'api.anthropic.com/*' => Http::response([
                'content' => [['type' => 'text', 'text' => 'Firewalls filter traffic.']],
                'usage' => ['input_tokens' => 10, 'output_tokens' => 5],
            ], 200),
        ]);

        $response = $this->actingAs($this->user())->postJson('/api/ai/generate', [
            'message' => 'What is a firewall?',
        ]);

        $response->assertStatus(200);
        $this->assertEquals('Firewalls filter traffic.', $response->json('content'));

        // Verify the request was built correctly for Anthropic.
        Http::assertSent(function (ClientRequest $req) {
            return str_contains($req->url(), '/v1/messages')
                && $req->hasHeader('x-api-key', 'sk-ant-secret')
                && $req->hasHeader('anthropic-version', '2023-06-01')
                && $req['model'] === 'claude-sonnet-4-20250514'
                && $req['messages'][0]['content'] === 'What is a firewall?';
        });
    }

    public function test_generate_returns_openai_answer(): void
    {
        $this->config([
            'name' => 'OpenAI Test',
            'provider' => 'openai',
            'model' => 'gpt-4o',
            'api_key' => 'sk-openai-secret',
        ]);

        Http::fake([
            'api.openai.com/*' => Http::response([
                'choices' => [['message' => ['role' => 'assistant', 'content' => 'Encryption protects data at rest.']]],
            ], 200),
        ]);

        $response = $this->actingAs($this->user())->postJson('/api/ai/generate', [
            'message' => 'How does encryption help?',
        ]);

        $response->assertStatus(200);
        $this->assertEquals('Encryption protects data at rest.', $response->json('content'));

        Http::assertSent(function (ClientRequest $req) {
            return str_contains($req->url(), '/chat/completions')
                && $req->hasHeader('Authorization', 'Bearer sk-openai-secret');
        });
    }

    public function test_generate_returns_google_answer(): void
    {
        $this->config([
            'name' => 'Gemini Test',
            'provider' => 'google',
            'model' => 'gemini-2.5-flash',
            'api_key' => 'goog-secret',
        ]);

        Http::fake([
            '*generativelanguage.googleapis.com*' => Http::response([
                'candidates' => [['content' => ['parts' => [['text' => 'MFA adds a second factor.']]]]],
            ], 200),
        ]);

        $response = $this->actingAs($this->user())->postJson('/api/ai/generate', [
            'message' => 'What is MFA?',
        ]);

        $response->assertStatus(200);
        $this->assertEquals('MFA adds a second factor.', $response->json('content'));

        Http::assertSent(function (ClientRequest $req) {
            return str_contains($req->url(), 'models/gemini-2.5-flash:generateContent')
                && $req->hasHeader('x-goog-api-key', 'goog-secret');
        });
    }

    public function test_generate_includes_system_prompt_and_history(): void
    {
        $this->config(['system_prompt' => 'You are a security analyst.']);

        Http::fake([
            'api.anthropic.com/*' => Http::response([
                'content' => [['text' => 'Use least privilege.']],
            ], 200),
        ]);

        $response = $this->actingAs($this->user())->postJson('/api/ai/generate', [
            'message' => 'And access control?',
            'history' => [
                ['role' => 'user', 'content' => 'Hi'],
                ['role' => 'assistant', 'content' => 'Hello'],
            ],
        ]);

        $response->assertStatus(200);

        Http::assertSent(function (ClientRequest $req) {
            // Anthropic gets the system prompt as a top-level "system" field.
            return str_contains($req['system'], 'You are AgVosb AI')
                && str_contains($req['system'], 'You are a security analyst.')
                && count($req['messages']) === 3
                && $req['messages'][2]['content'] === 'And access control?';
        });
    }

    public function test_google_stream_includes_agvosb_identity_system_instruction(): void
    {
        $this->config([
            'provider' => 'google',
            'model' => 'gemini-3.5-flash-lite',
            'api_key' => 'goog-secret',
        ]);

        Http::fake([
            '*' => Http::response([
                'candidates' => [['content' => ['parts' => [['text' => 'Hello']]]]],
            ], 200),
        ]);

        $response = $this->post('/api/ai/stream', ['message' => 'Hello']);
        $response->assertOk();
        $response->streamedContent();

        Http::assertSent(function (ClientRequest $req) {
            $data = $req->data();
            $prompt = $data['systemInstruction']['parts'][0]['text'] ?? '';

            return str_contains($prompt, 'You are AgVosb AI')
                && str_contains($prompt, 'Amosi Mpinga');
        });
    }

    public function test_generate_reports_provider_failure(): void
    {
        $this->config();

        Http::fake([
            'api.anthropic.com/*' => Http::response(['error' => 'invalid api key'], 401),
        ]);

        $response = $this->actingAs($this->user())->postJson('/api/ai/generate', [
            'message' => 'Test',
        ]);

        $response->assertStatus(502);
        $this->assertStringContainsString('Provider error', $response->json('message'));
    }

    public function test_stream_emits_content_frames_and_done(): void
    {
        $this->config();

        $sse = '';
        $sse .= "event: message_start\ndata: {\"type\":\"message_start\"}\n\n";
        $sse .= "event: content_block_delta\ndata: {\"type\":\"content_block_delta\",\"delta\":{\"type\":\"text_delta\",\"text\":\"Zero trust \"}}\n\n";
        $sse .= "event: content_block_delta\ndata: {\"type\":\"content_block_delta\",\"delta\":{\"type\":\"text_delta\",\"text\":\"means verify every request.\"}}\n\n";
        $sse .= "event: message_stop\ndata: {\"type\":\"message_stop\"}\n\n";

        Http::fake([
            'api.anthropic.com/*' => Http::response($sse, 200, ['Content-Type' => 'text/event-stream']),
        ]);

        $response = $this->actingAs($this->user())->post('/api/ai/stream', [
            'message' => 'Explain zero trust',
        ], ['Accept' => 'text/event-stream']);

        $response->assertStatus(200);
        $body = $response->streamedContent();

        $this->assertStringContainsString('Zero trust', $body);
        $this->assertStringContainsString('means verify every request.', $body);
        $this->assertStringContainsString('data: [DONE]', $body);

        // The two text deltas should be present as separate content frames.
        $this->assertSame(2, substr_count($body, '"content":'));
    }

    public function test_stream_surfaces_provider_error_as_frame(): void
    {
        $this->config();

        Http::fake([
            'api.anthropic.com/*' => Http::response(['error' => 'overloaded'], 529),
        ]);

        $response = $this->actingAs($this->user())->post('/api/ai/stream', [
            'message' => 'Test',
        ], ['Accept' => 'text/event-stream']);

        $response->assertStatus(200);
        $body = $response->streamedContent();
        $this->assertStringContainsString('Provider error', $body);
        $this->assertStringContainsString('[DONE]', $body);
    }

    public function test_stream_is_available_to_public_chat_guests(): void
    {
        $this->config([
            'provider' => 'google',
            'model' => 'gemini-2.5-flash',
            'api_key' => 'goog-secret',
        ]);

        Http::fake([
            '*generativelanguage.googleapis.com*' => Http::response([
                'candidates' => [['content' => ['parts' => [['text' => 'Public response']]]]],
            ], 200),
        ]);

        $this->post('/api/ai/stream', ['message' => 'x'])
            ->assertOk();
    }

    public function test_default_config_returns_404_when_none_configured(): void
    {
        $this->actingAs($this->user())->getJson('/api/ai/default-config')->assertStatus(404);
    }
}
