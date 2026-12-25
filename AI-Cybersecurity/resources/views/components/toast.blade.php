<div x-show="$store.ui.toasts.length"
     x-transition:enter="transition ease-out duration-300"
     x-transition:enter-start="opacity-0 translate-y-4"
     x-transition:enter-end="opacity-100 translate-y-0"
     class="fixed top-6 right-6 z-50 flex flex-col gap-2 pointer-events-none sm:top-8 sm:right-8">

    <template x-for="toast in $store.ui.toasts" :key="toast.id">
        <div x-show="toast.visible !== false"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 translate-x-4"
             x-transition:enter-end="opacity-100 translate-x-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-x-0"
             x-transition:leave-end="opacity-0 translate-x-4"
             @click.outside="$store.ui.removeToast(toast.id)"
             class="pointer-events-auto flex items-start gap-3 rounded-lg shadow-lg border shadow-[0px_0px_1px_0px_rgba(0,0,0,0.03),0px_1px_2px_0px_rgba(0,0,0,0.06)] bg-white dark:bg-[#161615] dark:border-[#3E3E3A] text-[#1b1b18] dark:text-[#ededec] min-w-[360px] max-w-xs p-4 animate-in slide-in-from-right sm:animate-in sm:fade-in sm:slide-in-from-right sm:duration-200">
            <div class="flex-shrink-0 mt-0.5">
                <span x-html="toast.icon" class="w-5 h-5 text-[#F53003] dark:text-[#ff4433]"></span>
            </div>
            <div class="flex-1 min-w-0 leading-none">
                <h4 class="text-sm font-semibold text-[#1b1b18] dark:text-[#ededec]">{{ toast.title }}</h4>
                <p class="mt-1 text-xs text-[#706f6c] dark:text-[#a1a09a]" x-html="toast.message"></p>
            </div>
            <button @click="$store.ui.removeToast(toast.id)"
                    class="flex-shrink-0 self-start mt-0.5 rounded-sm p-1.5 hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors"
                    :aria-label="`Dismiss ${toast.title}`">
                <svg class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
    </template>

</div>