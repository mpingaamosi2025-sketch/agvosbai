<?php

namespace Tests\Feature;

use App\Models\AiModelConfig;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdminApiKeyTest extends TestCase
{
    use RefreshDatabase;

    protected function adminUser(): User
    {
        return User::factory()->create(['is_admin' => true]);
    }

    public function test_admin_can_store_config_with_api_key(): void
    {
        $admin = $this->adminUser();
        $apiKey = 'sk-ant-test-key-12345';

        Http::preventStrayRequests();
        Http::fake([
            'api.anthropic.com/v1/models*' => Http::response([
                'data' => [['id' => 'claude-sonnet-4-20250514']],
            ]),
        ]);

        $response = $this->actingAs($admin)->post('/admin/configs', [
            'name' => 'Test Model',
            'provider' => 'anthropic',
            'model' => 'claude-sonnet-4-20250514',
            'api_key' => $apiKey,
            'base_url' => 'https://api.anthropic.com',
            'max_tokens' => 4096,
            'temperature' => 0.7,
            'is_default' => true,
        ], ['Accept' => 'application/json']);

        $response->assertStatus(200);
        $response->assertJsonPath('api_key_configured', true);
        $response->assertJsonPath('api_key_masked', '••••••••');
        $response->assertJsonMissingPath('api_key');
        $this->assertStringNotContainsString($apiKey, $response->getContent());

        $config = AiModelConfig::first();
        $this->assertNotNull($config);
        $this->assertEquals('Test Model', $config->name);

        // The accessor decrypts — the plaintext key round-trips.
        $this->assertEquals($apiKey, $config->api_key);

        // The raw DB value must be encrypted (not plaintext).
        $raw = \DB::table('ai_model_configs')->where('id', $config->id)->value('api_key');
        $this->assertNotEquals($apiKey, $raw);
        $this->assertEquals($apiKey, Crypt::decryptString($raw));
    }

    public function test_admin_can_store_config_without_api_key(): void
    {
        $admin = $this->adminUser();

        Http::preventStrayRequests();
        Http::fake([
            'localhost:11434/v1/models' => Http::response([
                'data' => [['id' => 'llama-3']],
            ]),
        ]);

        $response = $this->actingAs($admin)->post('/admin/configs', [
            'name' => 'Local Model',
            'provider' => 'custom',
            'model' => 'llama-3',
            'base_url' => 'http://localhost:11434/v1',
            'max_tokens' => 2048,
            'temperature' => 0.5,
            'is_active' => true,
        ], ['Accept' => 'application/json']);

        $response->assertStatus(200);

        $config = AiModelConfig::first();
        $this->assertNotNull($config);
        $this->assertNull($config->api_key);
    }

    public function test_admin_update_replaces_api_key_when_provided(): void
    {
        $admin = $this->adminUser();

        $config = AiModelConfig::create([
            'name' => 'Original',
            'provider' => 'anthropic',
            'model' => 'claude-sonnet-4-20250514',
            'api_key' => 'original-key',
            'is_active' => true,
        ]);

        Http::preventStrayRequests();
        Http::fake([
            'api.anthropic.com/v1/models*' => Http::response([
                'data' => [['id' => 'claude-sonnet-4-20250514']],
            ]),
        ]);

        $response = $this->actingAs($admin)->put("/admin/configs/{$config->id}", [
            'name' => 'Updated Model',
            'provider' => 'anthropic',
            'model' => 'claude-sonnet-4-20250514',
            'api_key' => 'sk-ant-new-key-67890',
        ], ['Accept' => 'application/json']);

        $response->assertStatus(200);
        $response->assertJsonMissingPath('api_key');
        $this->assertStringNotContainsString('sk-ant-new-key-67890', $response->getContent());

        $config->refresh();
        $this->assertEquals('Updated Model', $config->name);
        $this->assertEquals('sk-ant-new-key-67890', $config->api_key);
    }

    public function test_admin_update_keeps_api_key_when_left_blank(): void
    {
        $admin = $this->adminUser();

        $config = AiModelConfig::create([
            'name' => 'Original',
            'provider' => 'anthropic',
            'model' => 'claude-sonnet-4-20250514',
            'api_key' => 'original-key',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->put("/admin/configs/{$config->id}", [
            'name' => 'No Key Change',
            'provider' => 'anthropic',
            'model' => 'claude-sonnet-4-20250514',
            // no api_key field at all
        ], ['Accept' => 'application/json']);

        $response->assertStatus(200);

        $config->refresh();
        $this->assertEquals('No Key Change', $config->name);
        $this->assertEquals('original-key', $config->api_key);
    }

    public function test_configs_index_never_exposes_api_key(): void
    {
        $admin = $this->adminUser();

        AiModelConfig::create([
            'name' => 'Secret Model',
            'provider' => 'anthropic',
            'model' => 'claude-sonnet-4-20250514',
            'api_key' => 'sk-super-secret',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->getJson('/admin/configs');

        $response->assertStatus(200);
        $this->assertStringNotContainsString('sk-super-secret', $response->getContent());
        $response->assertJsonPath('0.api_key_masked', '••••••••');
    }

    public function test_admin_html_form_never_embeds_saved_api_key(): void
    {
        $admin = $this->adminUser();
        $apiKey = 'html-secret-key';

        AiModelConfig::create([
            'name' => 'Secret Model',
            'provider' => 'anthropic',
            'model' => 'claude-test',
            'api_key' => $apiKey,
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->get('/admin/configs');

        $response->assertOk()->assertSee('Saved key:');
        $this->assertStringNotContainsString($apiKey, $response->getContent());
    }

    public function test_default_config_endpoint_returns_config_without_api_key(): void
    {
        $user = User::factory()->create(['is_admin' => false]);

        AiModelConfig::create([
            'name' => 'Default Model',
            'provider' => 'openai',
            'model' => 'gpt-4o',
            'api_key' => 'sk-openai-secret',
            'is_default' => true,
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->getJson('/api/ai/default-config');

        $response->assertStatus(200);
        $json = $response->json();
        $this->assertArrayNotHasKey('api_key', $json);
        $this->assertStringNotContainsString('sk-openai-secret', $response->getContent());
        $this->assertEquals('Default Model', $json['name']);
        $this->assertEquals('gpt-4o', $json['model']);
    }

    public function test_non_admin_cannot_manage_configs(): void
    {
        $user = User::factory()->create(['is_admin' => false]);

        $this->actingAs($user)->postJson('/admin/configs', [
            'name' => 'X', 'provider' => 'openai', 'model' => 'gpt-4o',
        ])->assertStatus(403);
    }
}
