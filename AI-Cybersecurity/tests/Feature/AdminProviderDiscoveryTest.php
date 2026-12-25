<?php

namespace Tests\Feature;

use App\Models\AiModelConfig;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdminProviderDiscoveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_validates_key_and_receives_normalized_models_without_the_key(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'api.openai.com/v1/models' => Http::response([
                'data' => [[
                    'id' => 'gpt-test-model',
                    'owned_by' => 'openai',
                    'created' => 123,
                ]],
            ]),
        ]);

        $apiKey = 'test-secret-key';
        $response = $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->postJson('/admin/configs/discover-models', [
                'provider' => 'openai',
                'api_key' => $apiKey,
            ]);

        $response->assertOk()
            ->assertJsonPath('valid', true)
            ->assertJsonPath('models.0.id', 'gpt-test-model')
            ->assertJsonPath('models.0.name', 'gpt-test-model')
            ->assertJsonPath('models.0.metadata.owned_by', 'openai');
        $this->assertStringNotContainsString($apiKey, $response->getContent());
        Http::assertSent(fn (ClientRequest $request) => $request->hasHeader('Authorization', 'Bearer '.$apiKey));
    }

    public function test_invalid_key_is_rejected_without_provider_details(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'api.openai.com/v1/models' => Http::response(['error' => 'sensitive provider response'], 401),
        ]);

        $response = $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->postJson('/admin/configs/discover-models', [
                'provider' => 'openai',
                'api_key' => 'invalid-test-key',
            ]);

        $response->assertStatus(422)
            ->assertJsonPath('valid', false)
            ->assertJsonPath('message', 'The API key is invalid, expired, or revoked. Check the key and try again.');
        $this->assertStringNotContainsString('sensitive provider response', $response->getContent());
        $this->assertDatabaseCount('ai_model_configs', 0);
    }

    public function test_empty_provider_model_response_is_a_valid_empty_result(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'api.openai.com/v1/models' => Http::response(['data' => []]),
        ]);

        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->postJson('/admin/configs/discover-models', [
                'provider' => 'openai',
                'api_key' => 'test-key',
            ])
            ->assertOk()
            ->assertJsonPath('valid', true)
            ->assertJsonPath('models', [])
            ->assertJsonPath('message', 'The API key is valid, but the provider returned no models.');
    }

    public function test_saved_key_can_discover_models_without_being_returned_to_the_browser(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'api.openai.com/v1/models' => Http::response([
                'data' => [['id' => 'saved-key-model']],
            ]),
        ]);

        $config = AiModelConfig::create([
            'name' => 'Existing config',
            'provider' => 'openai',
            'model' => 'saved-key-model',
            'api_key' => 'saved-secret-key',
            'is_active' => true,
        ]);

        $response = $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->postJson('/admin/configs/discover-models', [
                'provider' => 'openai',
                'config_id' => $config->id,
            ]);

        $response->assertOk()->assertJsonPath('models.0.id', 'saved-key-model');
        $this->assertStringNotContainsString('saved-secret-key', $response->getContent());
        Http::assertSent(fn (ClientRequest $request) => $request->hasHeader('Authorization', 'Bearer saved-secret-key'));
    }

    public function test_provider_failure_returns_a_safe_unavailable_message(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'api.openai.com/v1/models' => Http::response(['error' => 'internal details'], 503),
        ]);

        $response = $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->postJson('/admin/configs/discover-models', [
                'provider' => 'openai',
                'api_key' => 'test-key',
            ]);

        $response->assertStatus(503)
            ->assertJsonPath('message', 'The provider is temporarily unavailable. Try again later.');
        $this->assertStringNotContainsString('internal details', $response->getContent());
    }

    public function test_insufficient_provider_permissions_return_a_clear_message(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'api.openai.com/v1/models' => Http::response([], 403),
        ]);

        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->postJson('/admin/configs/discover-models', [
                'provider' => 'openai',
                'api_key' => 'test-key',
            ])
            ->assertForbidden()
            ->assertJsonPath('message', 'The API key does not have permission to list models. Update its provider permissions.');
    }

    public function test_unexpected_provider_payload_is_rejected(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'api.openai.com/v1/models' => Http::response(['unexpected' => 'payload']),
        ]);

        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->postJson('/admin/configs/discover-models', [
                'provider' => 'openai',
                'api_key' => 'test-key',
            ])
            ->assertStatus(502)
            ->assertJsonPath('message', 'The provider returned an unexpected model list. Try again later.');
    }

    public function test_network_timeout_returns_a_retryable_message(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'api.openai.com/v1/models' => Http::failedConnection('cURL error 28: Operation timed out'),
        ]);

        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->postJson('/admin/configs/discover-models', [
                'provider' => 'openai',
                'api_key' => 'test-key',
            ])
            ->assertStatus(504)
            ->assertJsonPath('message', 'The provider request timed out. Try again.');
    }

    public function test_connection_failure_recommends_endpoint_and_network_checks(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'api.openai.com/v1/models' => Http::failedConnection('Could not resolve host'),
        ]);

        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->postJson('/admin/configs/discover-models', [
                'provider' => 'openai',
                'api_key' => 'test-key',
            ])
            ->assertStatus(503)
            ->assertJsonPath(
                'message',
                'The provider could not be reached. Check the selected provider, Base URL, and server network connection, then try again.',
            );
    }

    public function test_provider_rate_limit_is_reported_without_revealing_the_key(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'api.openai.com/v1/models' => Http::response(['error' => 'rate limit'], 429),
        ]);

        $response = $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->postJson('/admin/configs/discover-models', [
                'provider' => 'openai',
                'api_key' => 'rate-limited-test-key',
            ]);

        $response->assertStatus(429)
            ->assertJsonPath('message', 'The provider rate limit was reached. Wait briefly before trying again.');
        $this->assertStringNotContainsString('rate-limited-test-key', $response->getContent());
    }

    public function test_google_model_discovery_follows_pages_and_preserves_capabilities(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'generativelanguage.googleapis.com/v1beta/models*' => Http::sequence()
                ->push([
                    'models' => [[
                        'name' => 'models/gemini-test',
                        'displayName' => 'Gemini Test',
                        'inputTokenLimit' => 32768,
                        'supportedGenerationMethods' => ['generateContent'],
                    ]],
                    'nextPageToken' => 'next-page',
                ])
                ->push(['models' => [['name' => 'models/gemini-second']]]),
        ]);

        $response = $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->postJson('/admin/configs/discover-models', [
                'provider' => 'google',
                'api_key' => 'google-test-key',
            ]);

        $response->assertOk()
            ->assertJsonPath('models.0.id', 'gemini-test')
            ->assertJsonPath('models.0.name', 'Gemini Test')
            ->assertJsonPath('models.0.context_window', 32768)
            ->assertJsonPath('models.0.capabilities.0', 'generateContent')
            ->assertJsonPath('models.1.id', 'gemini-second');
        Http::assertSentCount(2);
        Http::assertSent(fn (ClientRequest $request) => str_contains($request->url(), 'pageToken=next-page'));
    }

    public function test_selected_discovered_model_is_persisted_with_encrypted_key_and_masked_response(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'api.openai.com/v1/models' => Http::response([
                'data' => [['id' => 'gpt-selected-model']],
            ]),
        ]);

        $apiKey = 'persisted-test-key';
        $response = $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->postJson('/admin/configs', [
                'name' => 'Selected provider model',
                'provider' => 'openai',
                'model' => 'gpt-selected-model',
                'api_key' => $apiKey,
                'is_active' => true,
            ]);

        $response->assertOk()
            ->assertJsonPath('model', 'gpt-selected-model')
            ->assertJsonPath('api_key_configured', true)
            ->assertJsonPath('api_key_masked', '••••••••')
            ->assertJsonMissingPath('api_key');
        $this->assertStringNotContainsString($apiKey, $response->getContent());

        $config = AiModelConfig::firstOrFail();
        $this->assertSame('gpt-selected-model', $config->model);
        $this->assertNotSame($apiKey, DB::table('ai_model_configs')->where('id', $config->id)->value('api_key'));
        $this->assertSame($apiKey, $config->api_key);
    }

    public function test_save_rejects_a_model_not_returned_by_provider(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'api.openai.com/v1/models' => Http::response([
                'data' => [['id' => 'available-model']],
            ]),
        ]);

        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->postJson('/admin/configs', [
                'name' => 'Unlisted model',
                'provider' => 'openai',
                'model' => 'not-in-provider-list',
                'api_key' => 'test-key',
            ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.model.0', 'Choose a model returned by the provider for the validated API key.');

        $this->assertDatabaseCount('ai_model_configs', 0);
    }

    public function test_failed_replacement_validation_preserves_existing_configuration(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'api.openai.com/v1/models' => Http::response([], 401),
        ]);

        $config = AiModelConfig::create([
            'name' => 'Original configuration',
            'provider' => 'openai',
            'model' => 'gpt-original-model',
            'api_key' => 'original-valid-key',
            'is_active' => true,
        ]);

        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->putJson("/admin/configs/{$config->id}", [
                'name' => 'Should not be saved',
                'provider' => 'openai',
                'model' => 'gpt-original-model',
                'api_key' => 'invalid-replacement-key',
                'is_active' => true,
            ])
            ->assertUnprocessable();

        $config->refresh();
        $this->assertSame('Original configuration', $config->name);
        $this->assertSame('original-valid-key', $config->api_key);
    }

    public function test_non_admin_cannot_discover_provider_models(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => false]))
            ->postJson('/admin/configs/discover-models', [
                'provider' => 'openai',
                'api_key' => 'test-key',
            ])
            ->assertForbidden();
    }

    public function test_guest_cannot_discover_provider_models(): void
    {
        $this->postJson('/admin/configs/discover-models', [
            'provider' => 'openai',
            'api_key' => 'test-key',
        ])->assertUnauthorized();
    }
}
