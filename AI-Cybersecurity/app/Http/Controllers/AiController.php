<?php

namespace App\Http\Controllers;

use App\Models\AiModelConfig;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class AiController extends Controller
{
    protected const IDENTITY_SYSTEM_PROMPT = 'You are AgVosb AI, an AI assistant created by AgVosb Technologies, co-founded by Amosi Mpinga. If asked who you are or who created or developed you, identify AgVosb Technologies and Amosi Mpinga. When a new conversation begins with an English greeting such as "hi", "hello", or "hey", introduce yourself exactly as: "Hello, I am AgVosb AI. I was created by AgVosb Technologies, co-founded by Amosi Mpinga." When greeted in Swahili, respond with: "Habari, mimi ni AgVosb AI. Nimetengenezwa na AgVosb Technologies, iliyoanzishwa kwa pamoja na Amosi Mpinga." Do not repeat the introduction in every response.';

    /**
     * Return the default model configuration (never returns the API key).
     */
    public function defaultConfig()
    {
        $config = AiModelConfig::default()->first() ?? AiModelConfig::active()->first();

        if (! $config) {
            return response()->json(['message' => 'No AI model configured'], 404);
        }

        return response()->json($this->publicConfig($config));
    }

    /**
     * Stream a chat completion back to the browser as server-sent events.
     */
    public function stream(Request $request)
    {
        $data = $request->validate([
            'message' => ['required', 'string'],
            'history' => ['nullable', 'array'],
        ]);

        $config = $this->resolveConfig($request);

        return response()->stream(function () use ($data, $config) {
            try {
                $this->proxyStream($config, $data['message'], $data['history'] ?? []);
            } catch (\Throwable $e) {
                $this->emit(['error' => $e->getMessage()]);
                $this->emit('[DONE]');
            }
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache',
            'X-Accel-Buffering' => 'no',
            'Connection' => 'keep-alive',
        ]);
    }

    /**
     * Non-streaming completion (fallback).
     */
    public function generate(Request $request)
    {
        $data = $request->validate([
            'message' => ['required', 'string'],
            'history' => ['nullable', 'array'],
        ]);

        $config = $this->resolveConfig($request);

        $payload = $this->buildPayload($config, $data['message'], $data['history'] ?? []);
        $endpoint = $this->endpoint($config);

        $response = $this->providerRequest($config)
            ->withHeaders($this->authHeaders($config))
            ->timeout(120)
            ->post($endpoint, array_merge($payload, ['stream' => false]));

        if ($response->failed()) {
            return response()->json([
                'message' => 'Provider error: '.$response->body(),
            ], 502);
        }

        $json = $response->json();

        return response()->json([
            'content' => $this->extractContent($config, $json),
            'usage' => $json['usage'] ?? null,
        ]);
    }

    // ---------------------------------------------------------------------
    // Helpers
    // ---------------------------------------------------------------------

    protected function resolveConfig(Request $request): AiModelConfig
    {
        if ($request->filled('config_id')) {
            $config = AiModelConfig::active()->find($request->input('config_id'));
            if ($config) {
                return $config;
            }
        }

        $config = AiModelConfig::default()->first() ?? AiModelConfig::active()->first();

        abort_if(! $config, 404, 'No AI model configured');

        return $config;
    }

    protected function publicConfig(AiModelConfig $config): array
    {
        return [
            'id' => $config->id,
            'name' => $config->name,
            'provider' => $config->provider,
            'model' => $config->model,
            'base_url' => $config->base_url,
            'system_prompt' => $config->system_prompt,
            'max_tokens' => $config->max_tokens,
            'temperature' => (float) $config->temperature,
        ];
    }

    protected function endpoint(AiModelConfig $config): string
    {
        $base = rtrim($config->base_url ?: $this->defaultBaseUrl($config->provider), '/');

        return match ($config->provider) {
            'anthropic' => $base.'/v1/messages',
            'google' => $base.(str_ends_with($base, '/v1beta') ? '' : '/v1beta').'/models/'.$config->model.':generateContent',
            default => $base.'/chat/completions',
        };
    }

    protected function defaultBaseUrl(string $provider): string
    {
        return match ($provider) {
            'anthropic' => 'https://api.anthropic.com',
            'google' => 'https://generativelanguage.googleapis.com',
            'openrouter' => 'https://openrouter.ai/api/v1',
            'openai' => 'https://api.openai.com/v1',
            default => 'https://api.openai.com/v1',
        };
    }

    protected function authHeaders(AiModelConfig $config): array
    {
        return match ($config->provider) {
            'anthropic' => [
                'x-api-key' => (string) $config->api_key,
                'anthropic-version' => '2023-06-01',
            ],
            'google' => [
                'x-goog-api-key' => (string) $config->api_key,
            ],
            default => [],
        };
    }

    protected function providerRequest(AiModelConfig $config)
    {
        $request = Http::acceptJson();

        return match ($config->provider) {
            'openai', 'openrouter', 'custom' => $request->withToken((string) $config->api_key),
            default => $request,
        };
    }

    protected function buildPayload(AiModelConfig $config, string $message, array $history): array
    {
        $messages = $this->buildMessages($config, $message, $history);

        if ($config->provider === 'anthropic') {
            $system = $this->effectiveSystemPrompt($config);
            $filtered = array_values(array_filter($messages, fn ($m) => $m['role'] !== 'system'));

            return array_filter([
                'model' => $config->model,
                'messages' => $filtered,
                'system' => $system ?: null,
                'max_tokens' => (int) $config->max_tokens,
                'temperature' => (float) $config->temperature,
                'stream' => true,
            ], fn ($v) => $v !== null);
        }

        if ($config->provider === 'google') {
            $contents = array_values(array_filter($messages, fn ($m) => $m['role'] !== 'system'));
            $contents = array_map(fn ($m) => [
                'role' => $m['role'] === 'assistant' ? 'model' : 'user',
                'parts' => [['text' => $m['content']]],
            ], $contents);

            $payload = [
                'contents' => $contents,
                'generationConfig' => [
                    'maxOutputTokens' => (int) $config->max_tokens,
                    'temperature' => (float) $config->temperature,
                ],
            ];

            $systemPrompt = $this->effectiveSystemPrompt($config);
            if ($systemPrompt !== '') {
                $payload['systemInstruction'] = [
                    'parts' => [['text' => $systemPrompt]],
                ];
            }

            return $payload;
        }

        return [
            'model' => $config->model,
            'messages' => $messages,
            'max_tokens' => (int) $config->max_tokens,
            'temperature' => (float) $config->temperature,
            'stream' => true,
        ];
    }

    protected function buildMessages(AiModelConfig $config, string $message, array $history): array
    {
        $messages = [];

        $systemPrompt = $this->effectiveSystemPrompt($config);
        if ($systemPrompt !== '') {
            $messages[] = ['role' => 'system', 'content' => $systemPrompt];
        }

        foreach ($history as $msg) {
            if (! isset($msg['role'], $msg['content'])) {
                continue;
            }
            $role = $msg['role'] === 'assistant' ? 'assistant' : 'user';
            $messages[] = ['role' => $role, 'content' => (string) $msg['content']];
        }

        $messages[] = ['role' => 'user', 'content' => $message];

        return $messages;
    }

    protected function effectiveSystemPrompt(AiModelConfig $config): string
    {
        $customPrompt = trim((string) $config->system_prompt);

        return trim(self::IDENTITY_SYSTEM_PROMPT.($customPrompt !== '' ? "\n\nAdditional configuration:\n".$customPrompt : ''));
    }

    protected function proxyStream(AiModelConfig $config, string $message, array $history): void
    {
        $payload = $this->buildPayload($config, $message, $history);
        $endpoint = $this->endpoint($config);

        if ($config->provider === 'google') {
            $response = $this->providerRequest($config)
                ->withHeaders(array_merge($this->authHeaders($config), [
                    'Accept' => 'application/json',
                    'Content-Type' => 'application/json',
                ]))
                ->timeout(120)
                ->post($endpoint, $payload);

            if ($response->failed()) {
                $this->emit(['error' => 'Provider error: '.$response->body()]);
                $this->emit('[DONE]');

                return;
            }

            $text = $this->extractContent($config, $response->json() ?? []);
            if ($text !== '') {
                $this->emit(['content' => $text]);
            } else {
                $this->emit([
                    'error' => 'The selected Google model returned no text. Choose a standard Gemini text/chat model instead of an audio or TTS model.',
                ]);
            }

            $this->emit('[DONE]');

            return;
        }

        $response = $this->providerRequest($config)
            ->withHeaders(array_merge($this->authHeaders($config), [
                'Accept' => 'text/event-stream',
                'Content-Type' => 'application/json',
            ]))
            ->withOptions(['stream' => true])
            ->timeout(120)
            ->post($endpoint, $payload);

        if ($response->failed()) {
            $this->emit(['error' => 'Provider error: '.$response->body()]);
            $this->emit('[DONE]');

            return;
        }

        $body = $response->toPsrResponse()->getBody();
        $buffer = '';

        while (! $body->eof()) {
            $chunk = $body->read(1024);
            if ($chunk === '') {
                continue;
            }

            $buffer .= $chunk;

            while (($pos = strpos($buffer, "\n")) !== false) {
                $line = substr($buffer, 0, $pos);
                $buffer = substr($buffer, $pos + 1);

                $text = $this->parseLine($config, trim($line));
                if ($text !== null) {
                    $this->emit(['content' => $text]);
                }
            }
        }

        $this->emit('[DONE]');
        @ob_flush();
        @flush();
    }

    protected function parseLine(AiModelConfig $config, string $line): ?string
    {
        if ($line === '' || ! str_starts_with($line, 'data:')) {
            return null;
        }

        $data = trim(substr($line, 5));

        if ($data === '' || $data === '[DONE]') {
            return null;
        }

        $json = json_decode($data, true);
        if (! is_array($json)) {
            return null;
        }

        return match ($config->provider) {
            'anthropic' => $json['delta']['text'] ?? null,
            'google' => $json['candidates'][0]['content']['parts'][0]['text'] ?? null,
            default => $json['choices'][0]['delta']['content'] ?? null,
        };
    }

    protected function extractContent(AiModelConfig $config, array $json): string
    {
        return match ($config->provider) {
            'anthropic' => $json['content'][0]['text'] ?? '',
            'google' => $json['candidates'][0]['content']['parts'][0]['text'] ?? '',
            default => $json['choices'][0]['message']['content'] ?? '',
        };
    }

    protected function emit($payload): void
    {
        if (is_array($payload)) {
            echo 'data: '.json_encode($payload)."\n\n";
        } else {
            echo 'data: '.$payload."\n\n";
        }
        @ob_flush();
        @flush();
    }
}
