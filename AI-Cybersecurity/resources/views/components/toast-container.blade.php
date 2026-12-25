{{-- Toast notification container — bound to Alpine.store('ui').toasts --}}
<div x-data>
    <div x-show="$store.ui.toasts.length > 0"
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0 translate-y-4"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed top-6 right-6 z-[60] flex flex-col gap-2 pointer-events-none sm:top-8 sm:right-8"
         role="region"
         aria-label="Notifications">

        <template x-for="toast in $store.ui.toasts" :key="toast.id">
            <div x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 translate-x-4"
                 x-transition:enter-end="opacity-100 translate-x-0"
                 x-transition:leave="transition ease-in duration-150"
                 x-transition:leave-start="opacity-100 translate-x-0"
                 x-transition:leave-end="opacity-0 translate-x-4"
                 class="pointer-events-auto flex items-start gap-3 rounded-lg border shadow-lg bg-white dark:bg-[#161615] dark:border-[#3E3E3A] border-gray-200 text-[#1b1b18] dark:text-[#ededec] min-w-[280px] max-w-sm p-4"
                 :class="{
                    'border-emerald-300 dark:border-emerald-700': toast.type === 'success',
                    'border-red-300 dark:border-red-800': toast.type === 'error',
                    'border-amber-300 dark:border-amber-700': toast.type === 'warning',
                 }"
                 role="status"
                 :aria-live="toast.type === 'error' ? 'assertive' : 'polite'">

                {{-- Icon per type --}}
                <div class="flex-shrink-0 mt-0.5">
                    {{-- success --}}
                    <svg x-show="toast.type === 'success'" class="w-5 h-5 text-emerald-500 dark:text-emerald-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    {{-- error --}}
                    <svg x-show="toast.type === 'error'" class="w-5 h-5 text-red-500 dark:text-red-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                    </svg>
                    {{-- warning --}}
                    <svg x-show="toast.type === 'warning'" class="w-5 h-5 text-amber-500 dark:text-amber-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11.42 15.17L17.25 21A2.652 2.652 0 0021 17.25l-5.877-5.876M11.42 15.17L2.25 5.992M11.42 15.17l-7.364 7.364A2.652 2.652 0 012 21.732V21h.768a.75.75 0 00.75-.75V18h.75a.75.75 0 00.75-.75V17h.75a.75.75 0 00.75-.75V16h2.25" />
                    </svg>
                    {{-- info / default --}}
                    <svg x-show="!['success', 'error', 'warning'].includes(toast.type)" class="w-5 h-5 text-[#F53003] dark:text-[#ff4433]" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z" />
                    </svg>
                </div>

                {{-- Message --}}
                <div class="flex-1 min-w-0">
                    <p class="text-sm leading-5 text-[#1b1b18] dark:text-[#ededec]" x-text="toast.message"></p>
                </div>

                {{-- Dismiss --}}
                <button @click="$store.ui.removeToast(toast.id)"
                        class="flex-shrink-0 self-start mt-0.5 rounded-md p-1 hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-[#F53003]"
                        aria-label="Dismiss notification">
                    <svg class="w-4 h-4 text-gray-400 dark:text-gray-500" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </template>
    </div>
</div>
