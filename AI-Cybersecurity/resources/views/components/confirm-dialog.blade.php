{{-- Delete conversation confirmation dialog — bound to Alpine.store('ui') --}}
<div x-data>
    <div x-cloak
         x-show="$store.ui.showDeleteConfirm"
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 flex items-center justify-center p-4">

        {{-- Click on overlay dismisses --}}
        <div @click="$store.ui.cancelDelete()"
             class="fixed inset-0 bg-black/50 backdrop-blur-sm cursor-default"></div>

        {{-- Modal --}}
        <div class="relative bg-white dark:bg-[#161615] rounded-lg border border-gray-300 dark:border-gray-600 w-full max-w-sm p-6 shadow-lg transform scale-95"
             @click.prevent
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 transform-scale-95"
             x-transition:enter-end="opacity-100 transform-scale-100"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100 transform-scale-100"
             x-transition:leave-end="opacity-0 transform-scale-95">

            <h3 class="text-lg font-semibold text-[#1b1b18] dark:text-[#ededec] mb-4" x-text="$store.ui.pendingConversationId ? 'Delete Conversation' : 'Clear All Conversations'"></h3>
            <p class="text-sm text-[#706f6c] dark:text-[#a1a09a] mb-6" x-text="$store.ui.pendingConversationId ? 'Are you sure you want to delete this conversation?' : 'Are you sure you want to clear all conversations?'"></p>

            <div class="flex gap-3">
                <button @click="$store.ui.cancelDelete()"
                        class="flex-1 py-2 px-4 rounded-md border border-gray-300 dark:border-gray-600 text-sm font-medium text-[#1b1b18] dark:text-[#ededec] hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-[#F53003]">
                    Cancel
                </button>
                <button @click="$store.ui.executeDelete()"
                        class="flex-1 py-2 px-4 rounded-md bg-[#F53003] text-white text-sm font-medium hover:bg-[#ff4433] transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-[#F53003] focus-visible:ring-offset-2"
                        x-text="$store.ui.pendingConversationId ? 'Delete' : 'Clear All'"></button>
            </div>
        </div>
    </div>
</div>