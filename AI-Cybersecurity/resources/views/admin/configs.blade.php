@extends('layouts.app')

@section('content')
<div class="min-h-full bg-[#FDFDFC] px-4 py-6 text-[#1b1b18] dark:bg-[#0a0a0a] dark:text-[#ededec] sm:px-6 sm:py-8" x-data="adminConfigs()">
    <div class="mx-auto max-w-7xl">
    <div class="mb-8 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-3">
            <div class="h-14 w-14 shrink-0 rounded-2xl bg-gradient-to-br from-cyan-400 via-blue-600 to-violet-600 p-0.5 shadow-sm">
                <img src="{{ asset('images/agvosbai.jpg') }}" alt="AgVosbAI" class="h-full w-full rounded-[0.9rem] bg-white object-contain p-0.5">
            </div>
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-blue-700 dark:text-cyan-300">AgVosbAI · Administration</p>
                <h1 class="mt-1 text-2xl font-semibold sm:text-3xl">AI Model Configurations</h1>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <a href="{{ route('chat') }}" class="rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-[#1b1b18] transition hover:bg-gray-50 dark:border-gray-600 dark:text-[#ededec] dark:hover:bg-gray-800">Back to chat</a>
        <button @click="openForm()" class="rounded-lg bg-gradient-to-r from-[#1749D8] to-[#13B8EE] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:brightness-110 focus:outline-none focus:ring-2 focus:ring-[#1749D8] focus:ring-offset-2 dark:focus:ring-offset-[#0a0a0a]">
            + Add Model
        </button>
        </div>
    </div>

    <div x-show="notification" x-cloak role="status" aria-live="polite"
         class="mb-4 rounded-lg border px-4 py-3"
         :class="notificationType === 'success' ? 'border-green-200 bg-green-50 text-green-800 dark:border-green-900/60 dark:bg-green-950/40 dark:text-green-300' : 'border-red-200 bg-red-50 text-red-800 dark:border-red-900/60 dark:bg-red-950/40 dark:text-red-300'"
         x-text="notification"></div>

    <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-[#161615]">
        <table class="w-full">
            <thead class="bg-gray-50 dark:bg-gray-800/70">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 sm:px-6">Name</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 sm:px-6">Provider</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 sm:px-6">Model</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 sm:px-6">Default</th>
                    <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 sm:px-6">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                <template x-for="config in configs" :key="config.id">
                    <tr class="transition hover:bg-gray-50/80 dark:hover:bg-gray-800/40">
                        <td class="px-4 py-4 text-sm font-medium text-[#1b1b18] dark:text-[#ededec] sm:px-6" x-text="config.name"></td>
                        <td class="px-4 py-4 text-sm text-gray-600 dark:text-gray-300 sm:px-6" x-text="config.provider"></td>
                        <td class="px-4 py-4 text-sm text-gray-600 dark:text-gray-300 sm:px-6" x-text="config.model"></td>
                        <td class="px-4 py-4 text-sm sm:px-6">
                            <span x-show="config.is_default" class="rounded-full bg-cyan-50 px-2.5 py-1 text-xs font-medium text-blue-800 dark:bg-cyan-950/50 dark:text-cyan-200">✓ Default</span>
                            <span x-show="!config.is_default" class="text-gray-400 dark:text-gray-500">—</span>
                        </td>
                        <td class="space-x-2 whitespace-nowrap px-4 py-4 text-right sm:px-6">
                            <button @click="editConfig(config)" class="text-sm font-medium text-[#1749D8] hover:text-[#13B8EE] dark:text-cyan-300 dark:hover:text-cyan-200">Edit</button>
                            <button @click="deleteConfig(config.id)" class="text-sm font-medium text-red-600 hover:text-red-700 dark:text-red-400 dark:hover:text-red-300">Delete</button>
                        </td>
                    </tr>
                </template>
                <tr x-show="configs.length === 0">
                    <td colspan="5" class="px-6 py-12 text-center text-sm text-gray-500 dark:text-gray-400">No model configurations yet. Click "Add Model" to get started.</td>
                </tr>
            </tbody>
        </table>
    </div>

    {{-- Form Modal --}}
    <div x-show="formOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4 backdrop-blur-sm" @click.self="closeForm()"
         @keydown.escape.window="if (formOpen) closeForm()">
        <div role="dialog" aria-modal="true" aria-labelledby="config-form-title" class="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-2xl border border-gray-200 bg-white text-[#1b1b18] shadow-2xl dark:border-gray-700 dark:bg-[#161615] dark:text-[#ededec]">
            <div class="border-b border-gray-200 px-5 py-4 dark:border-gray-700 sm:px-6">
                <h2 id="config-form-title" class="text-xl font-semibold" x-text="editingId ? 'Edit Model' : 'Add New Model'"></h2>
            </div>

            <form @submit.prevent="saveConfig()" class="space-y-4 p-5 sm:p-6">
                <div>
                    <label for="config-name" class="mb-1 block text-sm font-medium">Display Name *</label>
                    <input id="config-name" type="text" x-model="form.name" required class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-[#1b1b18] placeholder-gray-400 focus:border-transparent focus:outline-none focus:ring-2 focus:ring-[#1749D8] dark:border-gray-600 dark:bg-[#0a0a0a] dark:text-[#ededec] dark:placeholder-gray-500 dark:focus:ring-[#13B8EE]" placeholder="e.g., GPT-4 Turbo">
                </div>

                <div>
                    <label for="config-provider" class="mb-1 block text-sm font-medium">Provider *</label>
                    <select id="config-provider" x-model="form.provider" @change="providerChanged()" required class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-[#1b1b18] focus:border-transparent focus:outline-none focus:ring-2 focus:ring-[#1749D8] dark:border-gray-600 dark:bg-[#0a0a0a] dark:text-[#ededec] dark:focus:ring-[#13B8EE]">
                        <option value="">Select provider...</option>
                        <option value="openai">OpenAI (GPT)</option>
                        <option value="anthropic">Anthropic (Claude)</option>
                        <option value="google">Google (Gemini)</option>
                        <option value="openrouter">OpenRouter</option>
                        <option value="custom">Custom / Self-hosted</option>
                    </select>
                </div>

                <div>
                    <label for="config-model" class="mb-1 block text-sm font-medium">Available Model *</label>
                    <select id="config-model" x-model="form.model" required class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-[#1b1b18] focus:border-transparent focus:outline-none focus:ring-2 focus:ring-[#1749D8] disabled:cursor-not-allowed disabled:opacity-60 dark:border-gray-600 dark:bg-[#0a0a0a] dark:text-[#ededec] dark:focus:ring-[#13B8EE]"
                            :disabled="availableModels.length === 0">
                        <option value="">Validate your key to load available models...</option>
                        <template x-for="model in availableModels" :key="model.id">
                            <option :value="model.id" x-text="modelOptionLabel(model)"></option>
                        </template>
                    </select>
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Model IDs come directly from the selected provider.</p>
                    <p x-show="selectedModelDetails()" class="text-xs text-gray-600 dark:text-gray-300"
                       x-text="selectedModelDetails()"></p>
                </div>

                <div>
                    <label for="config-api-key" class="mb-1 block text-sm font-medium">API Key <span x-show="!editingId && form.provider !== 'custom'">*</span></label>
                    <div class="flex gap-2">
                        <input id="config-api-key" x-ref="apiKey" :type="showApiKey ? 'text' : 'password'"
                               @input="invalidateDiscovery()" :required="!editingId && form.provider !== 'custom'"
                               autocomplete="new-password" spellcheck="false"
                               class="min-w-0 flex-1 rounded-lg border border-gray-300 bg-white px-3 py-2 text-[#1b1b18] placeholder-gray-400 focus:border-transparent focus:outline-none focus:ring-2 focus:ring-[#1749D8] dark:border-gray-600 dark:bg-[#0a0a0a] dark:text-[#ededec] dark:placeholder-gray-500 dark:focus:ring-[#13B8EE]"
                               :placeholder="form.api_key_configured ? 'Enter a new key to replace the saved key' : 'Enter provider API key'">
                        <button type="button" @click="showApiKey = !showApiKey" :aria-pressed="showApiKey"
                                class="rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-[#1749D8] hover:bg-blue-50 dark:border-gray-600 dark:text-cyan-300 dark:hover:bg-gray-800" x-text="showApiKey ? 'Hide' : 'Show'"></button>
                    </div>
                    <p x-show="form.api_key_configured" class="mt-1 text-xs text-gray-600 dark:text-gray-300">
                        Saved key: <span class="font-mono" x-text="form.api_key_masked"></span>. Leave blank to keep it.
                    </p>
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Keys are encrypted at rest and never returned in API responses.</p>
                </div>

                <div>
                    <label for="config-base-url" class="mb-1 block text-sm font-medium">Base URL <span class="text-gray-400 dark:text-gray-500">(optional)</span></label>
                    <input id="config-base-url" type="url" x-model="form.base_url" @input="invalidateDiscovery()"
                           class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-[#1b1b18] placeholder-gray-400 focus:border-transparent focus:outline-none focus:ring-2 focus:ring-[#1749D8] dark:border-gray-600 dark:bg-[#0a0a0a] dark:text-[#ededec] dark:placeholder-gray-500 dark:focus:ring-[#13B8EE]"
                           :placeholder="form.provider === 'custom' ? 'https://your-provider.example/v1' : 'Leave blank for the official provider API'">
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Leave blank to use the selected provider's official endpoint. Set a URL only for a custom endpoint or proxy.</p>
                </div>

                <div class="space-y-2">
                    <button type="button" @click="loadModels()" :disabled="discovering || !form.provider" :aria-busy="discovering"
                            class="rounded-lg border border-[#1749D8] px-4 py-2 text-sm font-medium text-[#1749D8] transition hover:bg-blue-50 disabled:cursor-not-allowed disabled:opacity-50 dark:border-[#13B8EE] dark:text-cyan-300 dark:hover:bg-cyan-950/40">
                        <span x-show="!discovering">Validate &amp; Load Models</span>
                        <span x-show="discovering" class="inline-flex items-center gap-2">
                            <span class="h-4 w-4 animate-spin rounded-full border-2 border-current border-r-transparent" aria-hidden="true"></span>
                            Checking provider...
                        </span>
                    </button>
                    <p x-show="validationMessage" role="status" aria-live="polite" class="text-sm"
                       :class="validationStatus === 'success' ? 'text-green-700 dark:text-green-300' : (validationStatus === 'error' ? 'text-red-700 dark:text-red-300' : 'text-gray-600 dark:text-gray-300')"
                       x-text="validationMessage"></p>
                    <p x-show="availableModels.length > 0" class="text-xs text-gray-500 dark:text-gray-400"
                       x-text="availableModels.length + ' model(s) available'"></p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="config-max-tokens" class="mb-1 block text-sm font-medium">Max Tokens</label>
                        <input id="config-max-tokens" type="number" x-model.number="form.max_tokens" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-[#1b1b18] focus:border-transparent focus:outline-none focus:ring-2 focus:ring-[#1749D8] dark:border-gray-600 dark:bg-[#0a0a0a] dark:text-[#ededec] dark:focus:ring-[#13B8EE]" min="1" max="100000">
                    </div>
                    <div>
                        <label for="config-temperature" class="mb-1 block text-sm font-medium">Temperature</label>
                        <input id="config-temperature" type="number" x-model.number="form.temperature" step="0.01" min="0" max="2" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-[#1b1b18] focus:border-transparent focus:outline-none focus:ring-2 focus:ring-[#1749D8] dark:border-gray-600 dark:bg-[#0a0a0a] dark:text-[#ededec] dark:focus:ring-[#13B8EE]">
                    </div>
                </div>

                <div>
                    <label for="config-system-prompt" class="mb-1 block text-sm font-medium">System Prompt <span class="text-gray-400 dark:text-gray-500">(optional)</span></label>
                    <textarea id="config-system-prompt" x-model="form.system_prompt" rows="3" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-[#1b1b18] placeholder-gray-400 focus:border-transparent focus:outline-none focus:ring-2 focus:ring-[#1749D8] dark:border-gray-600 dark:bg-[#0a0a0a] dark:text-[#ededec] dark:placeholder-gray-500 dark:focus:ring-[#13B8EE]" placeholder="You are a helpful AI assistant specialized in cybersecurity..."></textarea>
                </div>

                <div class="flex items-center gap-4">
                    <label class="flex items-center gap-2">
                        <input type="checkbox" x-model="form.is_default" class="rounded accent-[#1749D8] dark:accent-[#13B8EE]">
                        <span class="text-sm text-[#1b1b18] dark:text-[#ededec]">Set as default model</span>
                    </label>
                    <label class="flex items-center gap-2">
                        <input type="checkbox" x-model="form.is_active" class="rounded accent-[#1749D8] dark:accent-[#13B8EE]">
                        <span class="text-sm text-[#1b1b18] dark:text-[#ededec]">Active</span>
                    </label>
                </div>

                <div class="flex justify-end gap-3 border-t border-gray-200 pt-4 dark:border-gray-700">
                    <button type="button" @click="closeForm()" class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium hover:bg-gray-50 dark:border-gray-600 dark:hover:bg-gray-800">Cancel</button>
                    <button type="submit" :disabled="saving || discovering || !validationPassed"
                            class="rounded-lg bg-gradient-to-r from-[#1749D8] to-[#13B8EE] px-4 py-2 text-sm font-semibold text-white transition hover:brightness-110 disabled:cursor-not-allowed disabled:opacity-50"
                            x-text="saving ? 'Saving...' : 'Save Configuration'"></button>
                </div>
            </form>
        </div>
        </div>
    </div>
</div>

<script>
function adminConfigs() {
    return {
        configs: @json($configs ?? []),
        formOpen: false,
        editingId: null,
        saving: false,
        discovering: false,
        showApiKey: false,
        validationPassed: false,
        validationStatus: 'idle',
        validationMessage: '',
        notification: '',
        notificationType: 'success',
        availableModels: [],
        form: {
            name: '',
            provider: '',
            model: '',
            base_url: '',
            system_prompt: '',
            max_tokens: 4096,
            temperature: 0.7,
            is_default: false,
            is_active: true,
            api_key_configured: false,
            api_key_masked: null,
        },
        getToken() {
            return document.querySelector('meta[name="csrf-token"]')?.content
        },
        openForm() {
            this.editingId = null
            this.form = this.emptyForm()
            this.availableModels = []
            this.$nextTick(() => { this.$refs.apiKey.value = '' })
            this.resetDiscovery(false)
            this.showApiKey = false
            this.formOpen = true
        },
        editConfig(config) {
            this.editingId = config.id
            this.form = { ...this.emptyForm(), ...config }
            this.availableModels = [{
                id: config.model,
                name: config.model,
                context_window: null,
                capabilities: [],
                metadata: {},
            }]
            this.resetDiscovery(true)
            this.showApiKey = false
            this.$nextTick(() => { this.$refs.apiKey.value = '' })
            this.formOpen = true
        },
        emptyForm() {
            return {
                name: '',
                provider: '',
                model: '',
                base_url: '',
                system_prompt: '',
                max_tokens: 4096,
                temperature: 0.7,
                is_default: false,
                is_active: true,
                api_key_configured: false,
                api_key_masked: null,
            }
        },
        resetDiscovery(passed) {
            this.validationPassed = passed
            this.validationStatus = passed ? 'success' : 'idle'
            this.validationMessage = ''
        },
        invalidateDiscovery() {
            this.validationPassed = false
            this.validationStatus = 'idle'
            this.validationMessage = ''
        },
        providerChanged() {
            this.form.model = ''
            this.form.base_url = ''
            this.availableModels = []
            this.$refs.apiKey.value = ''
            this.invalidateDiscovery()
        },
        modelOptionLabel(model) {
            const context = model.context_window ? ` · ${model.context_window.toLocaleString()} token context` : ''
            return `${model.name} (${model.id})${context}`
        },
        selectedModelDetails() {
            const model = this.availableModels.find(item => item.id === this.form.model)
            if (!model) return ''

            const capabilities = Array.isArray(model.capabilities) ? model.capabilities : []
            const details = []
            if (model.context_window) details.push(`${model.context_window.toLocaleString()} token context`)
            if (capabilities.length) details.push(`Capabilities: ${capabilities.join(', ')}`)
            return details.join(' · ')
        },
        async loadModels() {
            this.discovering = true
            this.validationStatus = 'loading'
            this.validationMessage = ''
            this.validationPassed = false

            try {
                const response = await fetch('/admin/configs/discover-models', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': this.getToken(),
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        provider: this.form.provider,
                        api_key: this.$refs.apiKey.value,
                        base_url: this.form.base_url || null,
                        config_id: this.editingId,
                    }),
                })
                const data = await response.json()

                if (!response.ok) {
                    throw new Error(data.message || 'Unable to validate this provider.')
                }

                this.availableModels = data.models
                this.validationPassed = true
                this.validationStatus = 'success'
                this.validationMessage = data.message
                if (!this.availableModels.some(model => model.id === this.form.model)) {
                    this.form.model = this.availableModels[0]?.id || ''
                }
            } catch (error) {
                this.validationStatus = 'error'
                this.validationMessage = error.message || 'Unable to validate this provider.'
            } finally {
                this.discovering = false
            }
        },
        closeForm() {
            this.formOpen = false
            this.editingId = null
            this.$refs.apiKey.value = ''
        },
        async deleteConfig(id) {
            if (!confirm('Delete this model configuration?')) return

            try {
                const response = await fetch(`/admin/configs/${id}`, {
                    method: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': this.getToken(), 'Accept': 'application/json' },
                })
                const data = await response.json()
                if (!response.ok) throw new Error(data.message || 'Unable to delete this configuration.')
                this.configs = this.configs.filter(config => config.id !== id)
                this.notification = 'Configuration deleted.'
                this.notificationType = 'success'
            } catch (error) {
                this.notification = error.message || 'Unable to delete this configuration.'
                this.notificationType = 'error'
            }
        },
        async saveConfig() {
            this.saving = true
            const url = this.editingId ? `/admin/configs/${this.editingId}` : '/admin/configs'
            const payload = {
                name: this.form.name,
                provider: this.form.provider,
                model: this.form.model,
                api_key: this.$refs.apiKey.value,
                base_url: this.form.base_url || null,
                system_prompt: this.form.system_prompt,
                max_tokens: this.form.max_tokens,
                temperature: this.form.temperature,
                is_default: this.form.is_default,
                is_active: this.form.is_active,
            }
            if (!payload.api_key) delete payload.api_key

            try {
                const response = await fetch(url, {
                    method: this.editingId ? 'PUT' : 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': this.getToken(),
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify(payload),
                })
                const data = await response.json()
                if (!response.ok) {
                    throw new Error(data.message || Object.values(data.errors || {}).flat().join('\n') || 'Unable to save this configuration.')
                }

                if (this.editingId) {
                    this.configs = this.configs.map(config => config.id === data.id ? data : config)
                } else {
                    this.configs = [data, ...this.configs]
                }
                this.notification = 'Configuration saved successfully.'
                this.notificationType = 'success'
                this.closeForm()
            } catch (error) {
                this.validationStatus = 'error'
                this.validationMessage = error.message || 'Unable to save this configuration.'
            } finally {
                this.saving = false
            }
        }
    }
}
</script>
@endsection