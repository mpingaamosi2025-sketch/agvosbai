/**
 * Real AI API Client
 *
 * Communicates with the Laravel backend to stream responses from configured AI models.
 * Supports OpenAI-compatible, Anthropic, and Google Gemini APIs.
 */

export class ApiClient {
    constructor(baseUrl = '') {
        this.baseUrl = baseUrl;
        this.abortController = null;
    }

    /**
     * Get the default model configuration from the server
     */
    async getDefaultConfig() {
        const response = await fetch(`${this.baseUrl}/api/ai/default-config`, {
            headers: { 'Accept': 'application/json' },
        });

        if (!response.ok) {
            throw new Error('No default AI model configured');
        }

        return response.json();
    }

    /**
     * Stream a response from the AI model
     * @param {string} userMessage
     * @param {Array} conversationHistory
     * @param {Object} config - Model configuration from server
     * @returns {AsyncGenerator} Yields chunks of the response
     */
    async *streamResponse(userMessage, conversationHistory, config) {
        this.abortController = new AbortController();

        const payload = {
            message: userMessage,
            history: conversationHistory,
            config: {
                provider: config.provider,
                model: config.model,
                base_url: config.base_url,
                system_prompt: config.system_prompt,
                max_tokens: config.max_tokens,
                temperature: config.temperature,
            },
        };

        const response = await fetch(`${this.baseUrl}/api/ai/stream`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'text/event-stream',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content,
            },
            body: JSON.stringify(payload),
            signal: this.abortController.signal,
        });

        if (!response.ok) {
            const error = await response.json().catch(() => ({ message: 'Request failed' }));
            throw new Error(error.message || `HTTP ${response.status}`);
        }

        const reader = response.body.getReader();
        const decoder = new TextDecoder();
        let buffer = '';

        try {
            while (true) {
                const { done, value } = await reader.read();
                if (done) break;

                buffer += decoder.decode(value, { stream: true });
                const lines = buffer.split('\n');
                buffer = lines.pop(); // Keep incomplete line in buffer

                for (const line of lines) {
                    if (line.startsWith('data: ')) {
                        const data = line.slice(6).trim();
                        if (data === '[DONE]') return;

                        try {
                            const parsed = JSON.parse(data);
                            yield parsed;
                        } catch {
                            // Ignore parse errors for incomplete chunks
                        }
                    }
                }
            }
        } finally {
            reader.releaseLock();
        }
    }

    /**
     * Non-streaming response (fallback)
     */
    async generateResponse(userMessage, conversationHistory, config) {
        this.abortController = new AbortController();

        const payload = {
            message: userMessage,
            history: conversationHistory,
            config: {
                provider: config.provider,
                model: config.model,
                base_url: config.base_url,
                system_prompt: config.system_prompt,
                max_tokens: config.max_tokens,
                temperature: config.temperature,
            },
        };

        const response = await fetch(`${this.baseUrl}/api/ai/generate`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content,
            },
            body: JSON.stringify(payload),
            signal: this.abortController.signal,
        });

        if (!response.ok) {
            const error = await response.json().catch(() => ({ message: 'Request failed' }));
            throw new Error(error.message || `HTTP ${response.status}`);
        }

        return response.json();
    }

    abort() {
        if (this.abortController) {
            this.abortController.abort();
            this.abortController = null;
        }
    }
}

// Export singleton
export const apiClient = new ApiClient();