<?php

namespace App\Http\Controllers;

use App\Exceptions\ProviderModelDiscoveryException;
use App\Models\AiModelConfig;
use App\Services\AiProviderModelDiscovery;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminController extends Controller
{
    public function dashboard()
    {
        $stats = [
            'total_models' => AiModelConfig::count(),
            'active_models' => AiModelConfig::active()->count(),
        ];

        return view('admin.dashboard', compact('stats'));
    }

    public function configsIndex(Request $request)
    {
        $configs = AiModelConfig::orderBy('is_default', 'desc')
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(fn (AiModelConfig $config) => $this->configResponse($config));

        if ($request->expectsJson()) {
            return response()->json($configs);
        }

        return view('admin.configs', compact('configs'));
    }

    public function discoverModels(Request $request, AiProviderModelDiscovery $discovery)
    {
        $validated = $request->validate([
            'provider' => ['required', 'string', Rule::in(['openai', 'anthropic', 'google', 'openrouter', 'custom'])],
            'api_key' => ['nullable', 'string', 'max:4096'],
            'base_url' => ['nullable', 'url', 'max:500'],
            'config_id' => ['nullable', 'integer'],
        ]);

        $config = isset($validated['config_id'])
            ? AiModelConfig::find($validated['config_id'])
            : null;
        $apiKey = $validated['api_key'] ?? '';

        if ($apiKey === '' && $config?->provider === $validated['provider']) {
            $apiKey = (string) $config->api_key;
        }

        if ($validated['provider'] !== 'custom' && $apiKey === '') {
            throw ValidationException::withMessages([
                'api_key' => 'Enter an API key before validating this provider.',
            ]);
        }

        if ($validated['provider'] === 'custom' && blank($validated['base_url'] ?? null)) {
            throw ValidationException::withMessages([
                'base_url' => 'A base URL is required for a custom provider.',
            ]);
        }

        try {
            $models = $discovery->discover(
                $validated['provider'],
                $apiKey,
                $validated['base_url'] ?? null,
            );
        } catch (ProviderModelDiscoveryException $exception) {
            return response()->json([
                'valid' => false,
                'message' => $exception->getMessage(),
            ], $exception->status);
        }

        return response()->json([
            'valid' => true,
            'message' => $models === []
                ? 'The API key is valid, but the provider returned no models.'
                : 'API key validated. Choose a model to continue.',
            'models' => $models,
        ]);
    }

    public function store(Request $request, AiProviderModelDiscovery $discovery)
    {
        $validated = $this->validateConfig($request);
        $apiKey = $validated['api_key'] ?? '';

        if ($validated['provider'] !== 'custom' && $apiKey === '') {
            throw ValidationException::withMessages([
                'api_key' => 'Enter and validate an API key before saving this provider.',
            ]);
        }

        $this->validateSelectedModel(
            $discovery,
            $validated['provider'],
            $apiKey,
            $validated['base_url'] ?? null,
            $validated['model'],
        );

        $config = $this->persistConfig($validated);

        return response()->json($this->configResponse($config));
    }

    public function update(Request $request, AiModelConfig $config, AiProviderModelDiscovery $discovery)
    {
        $validated = $this->validateConfig($request);
        $providedApiKey = $request->filled('api_key');
        $providerChanged = $validated['provider'] !== $config->provider;
        $modelChanged = $validated['model'] !== $config->model;

        if ($providerChanged && ! $providedApiKey && $validated['provider'] !== 'custom') {
            throw ValidationException::withMessages([
                'api_key' => 'Enter and validate an API key when changing providers.',
            ]);
        }

        $apiKey = $providedApiKey ? $validated['api_key'] : (string) $config->api_key;
        if ($providerChanged && ! $providedApiKey && $validated['provider'] === 'custom') {
            $apiKey = '';
            $validated['api_key'] = null;
        }

        if ($validated['provider'] !== 'custom' && $apiKey === '') {
            throw ValidationException::withMessages([
                'api_key' => 'Enter and validate an API key before saving this provider.',
            ]);
        }

        if ($providedApiKey || $providerChanged || $modelChanged) {
            $this->validateSelectedModel(
                $discovery,
                $validated['provider'],
                $apiKey,
                $validated['base_url'] ?? null,
                $validated['model'],
            );
        }

        if (! $providedApiKey && ! $providerChanged) {
            unset($validated['api_key']);
        }

        $config = $this->persistConfig($validated, $config);

        return response()->json($this->configResponse($config));
    }

    public function destroy(AiModelConfig $config)
    {
        $config->delete();

        return response()->json(['message' => 'Deleted']);
    }

    private function validateSelectedModel(
        AiProviderModelDiscovery $discovery,
        string $provider,
        string $apiKey,
        ?string $baseUrl,
        string $modelId,
    ): void {
        try {
            $models = $discovery->discover($provider, $apiKey, $baseUrl);
        } catch (ProviderModelDiscoveryException $exception) {
            throw ValidationException::withMessages([
                'api_key' => $exception->getMessage(),
            ]);
        }

        if (! collect($models)->contains(fn (array $model) => $model['id'] === $modelId)) {
            throw ValidationException::withMessages([
                'model' => 'Choose a model returned by the provider for the validated API key.',
            ]);
        }
    }

    private function persistConfig(array $validated, ?AiModelConfig $config = null): AiModelConfig
    {
        if ($validated['is_default'] ?? false) {
            AiModelConfig::query()
                ->when($config, fn ($query) => $query->where('id', '!=', $config->id))
                ->update(['is_default' => false]);
        }

        if ($config) {
            $config->update($validated);

            return $config->refresh();
        }

        return AiModelConfig::create($validated);
    }

    private function configResponse(AiModelConfig $config): array
    {
        $result = $config->toArray();
        $hasApiKey = $config->getRawOriginal('api_key') !== null;

        $result['api_key_configured'] = $hasApiKey;
        $result['api_key_masked'] = $hasApiKey ? '••••••••' : null;

        return $result;
    }

    private function validateConfig(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'provider' => ['required', 'string', Rule::in(['openai', 'anthropic', 'google', 'openrouter', 'custom'])],
            'model' => ['required', 'string', 'max:255'],
            'api_key' => ['nullable', 'string', 'max:4096'],
            'base_url' => ['nullable', 'url', 'max:500', Rule::requiredIf($request->input('provider') === 'custom')],
            'system_prompt' => ['nullable', 'string'],
            'max_tokens' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'temperature' => ['nullable', 'numeric', 'min:0', 'max:2'],
            'is_default' => ['boolean'],
            'is_active' => ['boolean'],
        ]);
    }
}
