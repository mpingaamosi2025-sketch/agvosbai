<?php

namespace App\Services;

use App\Exceptions\ProviderModelDiscoveryException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class AiProviderModelDiscovery
{
    /**
     * @return list<array{
     *     id: string,
     *     name: string,
     *     context_window: int|null,
     *     capabilities: array,
     *     metadata: array
     * }>
     */
    public function discover(string $provider, string $apiKey, ?string $baseUrl = null): array
    {
        $endpoint = $this->endpoint($provider, $baseUrl);
        $headers = $this->headers($provider, $apiKey);
        $models = [];
        $cursor = null;
        $seenCursors = [];

        do {
            $query = $this->query($provider, $cursor);

            try {
                $response = Http::acceptJson()
                    ->connectTimeout(5)
                    ->timeout(15)
                    ->withoutRedirecting()
                    ->withHeaders($headers)
                    ->get($endpoint, $query);
            } catch (ConnectionException $exception) {
                $message = strtolower($exception->getMessage());
                $timedOut = str_contains($message, 'timeout') || str_contains($message, 'timed out');

                throw new ProviderModelDiscoveryException(
                    $timedOut ? 504 : 503,
                    $timedOut
                        ? 'The provider request timed out. Try again.'
                        : 'The provider could not be reached. Check the selected provider, Base URL, and server network connection, then try again.',
                );
            }

            if ($response->status() === 401) {
                throw new ProviderModelDiscoveryException(
                    422,
                    'The API key is invalid, expired, or revoked. Check the key and try again.',
                );
            }

            if ($response->status() === 403) {
                throw new ProviderModelDiscoveryException(
                    403,
                    'The API key does not have permission to list models. Update its provider permissions.',
                );
            }

            if ($response->status() === 429) {
                throw new ProviderModelDiscoveryException(
                    429,
                    'The provider rate limit was reached. Wait briefly before trying again.',
                );
            }

            if ($response->status() === 408) {
                throw new ProviderModelDiscoveryException(
                    504,
                    'The provider request timed out. Try again.',
                );
            }

            if ($response->serverError()) {
                throw new ProviderModelDiscoveryException(
                    503,
                    'The provider is temporarily unavailable. Try again later.',
                );
            }

            if ($response->failed()) {
                throw new ProviderModelDiscoveryException(
                    502,
                    'The provider rejected the model request. Check the provider settings and try again.',
                );
            }

            $payload = $response->json();
            $items = $this->items($provider, $payload);

            if ($items === null) {
                throw new ProviderModelDiscoveryException(
                    502,
                    'The provider returned an unexpected model list. Try again later.',
                );
            }

            foreach ($items as $item) {
                if (is_array($item)) {
                    $model = $this->normalize($provider, $item);
                    if ($model !== null) {
                        $models[] = $model;
                    }
                }
            }

            $cursor = $this->nextCursor($provider, $payload);

            if ($cursor !== null) {
                if (isset($seenCursors[$cursor])) {
                    throw new ProviderModelDiscoveryException(
                        502,
                        'The provider returned invalid pagination data. Try again later.',
                    );
                }

                $seenCursors[$cursor] = true;
            }
        } while ($cursor !== null);

        return $models;
    }

    private function endpoint(string $provider, ?string $baseUrl): string
    {
        $base = rtrim($baseUrl ?: match ($provider) {
            'anthropic' => 'https://api.anthropic.com',
            'google' => 'https://generativelanguage.googleapis.com/v1beta',
            'openrouter' => 'https://openrouter.ai/api/v1',
            'openai' => 'https://api.openai.com/v1',
            default => '',
        }, '/');

        return match ($provider) {
            'anthropic' => $base.'/'.(str_ends_with($base, '/v1') ? '' : 'v1/').'models',
            'google' => $base.(str_ends_with($base, '/v1beta') ? '' : '/v1beta').'/models',
            default => $base.'/models',
        };
    }

    private function headers(string $provider, string $apiKey): array
    {
        if ($apiKey === '') {
            return [];
        }

        return match ($provider) {
            'anthropic' => [
                'x-api-key' => $apiKey,
                'anthropic-version' => '2023-06-01',
            ],
            'google' => ['x-goog-api-key' => $apiKey],
            default => ['Authorization' => 'Bearer '.$apiKey],
        };
    }

    private function query(string $provider, ?string $cursor): array
    {
        return match ($provider) {
            'anthropic' => array_filter(['limit' => 1000, 'after_id' => $cursor]),
            'google' => array_filter(['pageSize' => 1000, 'pageToken' => $cursor]),
            default => [],
        };
    }

    private function items(string $provider, mixed $payload): ?array
    {
        if (! is_array($payload)) {
            return null;
        }

        $key = $provider === 'google' ? 'models' : 'data';

        return isset($payload[$key]) && is_array($payload[$key])
            ? $payload[$key]
            : null;
    }

    private function nextCursor(string $provider, mixed $payload): ?string
    {
        if (! is_array($payload)) {
            return null;
        }

        if ($provider === 'google') {
            $cursor = $payload['nextPageToken'] ?? null;

            return is_string($cursor) && $cursor !== '' ? $cursor : null;
        }

        if ($provider === 'anthropic' && ($payload['has_more'] ?? false)) {
            $cursor = $payload['last_id'] ?? null;

            if (! is_string($cursor) || $cursor === '') {
                throw new ProviderModelDiscoveryException(
                    502,
                    'The provider returned invalid pagination data. Try again later.',
                );
            }

            return $cursor;
        }

        return null;
    }

    private function normalize(string $provider, array $item): ?array
    {
        $rawId = $item['id'] ?? $item['name'] ?? null;
        if (! is_string($rawId) || $rawId === '') {
            return null;
        }

        $id = $provider === 'google' && str_starts_with($rawId, 'models/')
            ? substr($rawId, strlen('models/'))
            : $rawId;

        $name = $item['display_name']
            ?? $item['displayName']
            ?? $item['name']
            ?? $id;

        $capabilities = $item['capabilities']
            ?? $item['supported_generation_methods']
            ?? $item['supportedGenerationMethods']
            ?? $item['supported_parameters']
            ?? [];

        $metadataKeys = [
            'created',
            'owned_by',
            'description',
            'architecture',
            'inputTokenLimit',
            'outputTokenLimit',
            'supported_parameters',
            'supportedGenerationMethods',
            'supported_generation_methods',
        ];

        return [
            'id' => $id,
            'name' => is_string($name) ? $name : $id,
            'context_window' => $this->contextWindow($item),
            'capabilities' => is_array($capabilities) ? $capabilities : [],
            'metadata' => array_intersect_key($item, array_flip($metadataKeys)),
        ];
    }

    private function contextWindow(array $item): ?int
    {
        foreach (['context_window', 'context_length', 'inputTokenLimit'] as $key) {
            if (isset($item[$key]) && is_numeric($item[$key])) {
                return (int) $item[$key];
            }
        }

        return null;
    }
}
