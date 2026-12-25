{{-- Composer Component --}}
<div class="flex-shrink-0 border-t border-gray-200 dark:border-gray-800 bg-white dark:bg-[#0a0a0a] p-4 z-20"
     @keydown="$store.app.handleKeydown($event)"
     role="complementary"
     aria-label="Message composer">

    {{-- Attachment Preview Row --}}
    <div x-show="$store.app.attachments.length > 0"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 transform -translate-y-2"
         x-transition:enter-end="opacity-100 transform translate-y-0"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 transform translate-y-0"
         x-transition:leave-end="opacity-0 transform -translate-y-2"
         class="flex flex-wrap gap-2 mb-3">
        <template x-for="attachment in $store.app.attachments" :key="attachment.id">
            <div class="relative group flex items-center gap-2 rounded-lg border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-800 p-2"
                 x-show="$store.app.attachments.length > 0"
                 x-transition>
                {{-- Image preview --}}
                <template x-if="attachment.preview">
                    <img :src="attachment.preview"
                         :alt="attachment.name"
                         class="w-12 h-12 object-cover rounded-md flex-shrink-0">
                </template>
                {{-- File icon --}}
                <template x-if="!attachment.preview">
                    <div class="w-12 h-12 flex-shrink-0 flex items-center justify-center rounded-md bg-gray-200 dark:bg-gray-700">
                        <svg class="w-5 h-5 text-gray-400 dark:text-gray-500" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 6.326a3 3 0 013 3.828l2.732 2.732a3 3 0 01-4.243 4.243L3.326 10.567a3 3 0 013-4.242zM3 10.5H6v3H3zM12 16.5V19H9v-2.5z" />
                        </svg>
                    </div>
                </template>

                <div class="flex-1 min-w-0">
                    <div class="flex items-center gap-1">
                        <h4 class="text-xs font-medium text-[#1b1b18] dark:text-[#ededec] truncate" x-text="attachment.name"></h4>
                        <span class="text-xs text-gray-400 dark:text-gray-500" x-text="window.formatBytes(attachment.size)"></span>
                    </div>
                    <button @click="$store.app.removeAttachment(attachment.id)"
                            class="ml-auto -mt-1 p-1 text-gray-400 hover:text-red-600 dark:hover:text-red-400 hover:bg-red-50 dark:hover:bg-red-900/20 rounded-md transition-colors"
                            aria-label="Remove attachment">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>
        </template>
        <button @click="$store.app.clearAttachments()"
                class="px-3 py-1.5 rounded-lg text-xs text-gray-500 hover:text-gray-900 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors">
            Clear all
        </button>
    </div>

    {{-- Composer Input Row --}}
    <div class="flex items-end gap-2">
        {{-- Attach button --}}
        <label class="relative p-2 rounded-lg text-gray-400 hover:text-[#1749D8] dark:hover:text-[#13B8EE] hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors flex-shrink-0"
               aria-label="Attach files">
            <input type="file"
                   multiple
                   @change="$store.app.handleFileSelect($event)"
                   class="absolute inset-0 w-full h-full opacity-0 cursor-pointer"
                   accept="image/*,.pdf,.doc,.docx,.txt,.zip">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
            </svg>
        </label>

        {{-- Text Input --}}
        <div class="flex-1 relative">
            <textarea x-model="$store.app.composerContent"
                      x-init="$el.style.height = $el.scrollHeight + 'px'; $watch('$store.app.composerContent', () => { $el.style.height = 'auto'; $el.style.height = Math.min($el.scrollHeight, 200) + 'px' })"
                      :placeholder="$store.app.currentConversation ? 'Type a message...' : 'Start a new conversation...'"
                      @keydown.enter.exact.prevent="$store.app.sendMessage()"
                      @keydown.shift.enter="$event.stopPropagation()"
                      class="w-full px-4 py-3 rounded-xl border border-gray-200 dark:border-gray-600 bg-white dark:bg-[#0a0a0a] text-[#1b1b18] dark:text-[#ededec] placeholder-gray-400 dark:placeholder-gray-500 resize-none focus:outline-none focus:ring-2 focus:ring-[#1749D8] focus:border-transparent min-h-[52px] leading-snug"
                      :disabled="!$store.app.currentConversation || $store.app.isGenerating || $store.app.isSubmitting"
                      rows="1"
                      aria-label="Message input"
                      spellcheck="true"></textarea>

            {{-- Character count / status hint --}}
            <div class="absolute bottom-1 right-2 text-[10px] text-gray-400 dark:text-gray-600 pointer-events-none">
                <span x-show="$store.app.composerContent.length > 0" x-text="$store.app.composerContent.length"></span>
                <span x-show="$store.app.composerContent.length === 0" class="hidden">0</span>
            </div>
        </div>

        {{-- Send button --}}
        <button @click="$store.app.sendMessage()"
                :disabled="($store.app.composerContent.trim() === '' && $store.app.attachments.length === 0) || $store.app.isGenerating || $store.app.isSubmitting || !$store.app.currentConversation"
                class="px-5 py-3 rounded-xl font-medium transition-all duration-200"
                :class="($store.app.composerContent.trim() === '' && $store.app.attachments.length === 0) || $store.app.isGenerating || $store.app.isSubmitting || !$store.app.currentConversation
                    ? 'bg-gray-100 dark:bg-gray-800 text-gray-400 dark:text-gray-500 cursor-not-allowed'
                    : 'bg-[#1749D8] dark:bg-[#13B8EE] text-white hover:bg-[#13B8EE] dark:hover:bg-[#1749D8] shadow-sm hover:shadow-md transform hover:scale-[1.02]'"
                aria-label="Send message">
            <span x-show="!$store.app.isGenerating && !$store.app.isSubmitting">Send</span>
            <span x-show="$store.app.isGenerating || $store.app.isSubmitting" class="flex items-center gap-1">
                <svg class="w-4 h-4 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <span>Sending...</span>
            </span>
        </button>

        {{-- Stop button (when generating) --}}
        <button x-show="$store.app.isGenerating"
                @click="$store.app.stopGeneration()"
                class="px-3 py-3 rounded-lg text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-900/20 transition-colors flex-shrink-0"
                aria-label="Stop generation">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
        </button>
    </div>

    {{-- Keyboard shortcut hint --}}
    <div class="mt-2 flex justify-end text-[10px] text-gray-400 dark:text-gray-600">
        <span>⌘/Ctrl + Enter to send</span>
    </div>

    {{-- Empty state notice when no conversation --}}
    <div x-show="!$store.app.currentConversation"
         class="mt-2 text-center text-xs text-gray-400 dark:text-gray-500">
        Start a new conversation to begin chatting
    </div>
</div>