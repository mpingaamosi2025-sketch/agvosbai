@extends('layouts.app')

@section('content')
    {{-- Mobile Sidebar Overlay --}}
    <div x-show="$store.ui.mobileDrawerOpen"
         @click="$store.ui.closeMobileDrawer()"
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-40 bg-black/50 md:hidden"
             aria-hidden="true"></div>

    {{-- Main App Container --}}
    <div class="flex h-dvh min-h-0 flex-col overflow-hidden md:flex-row">

        {{-- Sidebar --}}
        <aside id="sidebar"
               class="fixed inset-y-0 left-0 z-50 w-72 flex flex-col border-r border-gray-200 dark:border-gray-700 bg-white dark:bg-[#161615] -translate-x-full transition-all duration-300 ease-in-out md:relative md:inset-auto md:z-30 md:translate-x-0 md:flex-shrink-0"
               :class="{ 'translate-x-0': $store.ui.mobileDrawerOpen, '-translate-x-full': !$store.ui.mobileDrawerOpen, 'md:w-16': !$store.ui.sidebarOpen, 'md:w-72': $store.ui.sidebarOpen }"
               aria-label="Conversations sidebar">

            {{-- Sidebar Header --}}
            <div class="flex items-center justify-between h-16 px-4 border-b border-gray-200 dark:border-gray-700 flex-shrink-0">
                <div class="flex items-center gap-3">
                    {{-- Logo --}}
                    <div class="flex items-center justify-center w-8 h-8 rounded-lg bg-[#1749D8] dark:bg-[#13B8EE] text-white">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 011.242 7.244l-4.5 4.5a4.5 4.5 0 01-6.364-6.364l1.757-1.757m13.35-.622l1.757-1.757a4.5 4.5 0 00-6.364-6.364l-4.5 4.5a4.5 4.5 0 001.242 7.244" />
                        </svg>
                    </div>
                    <span x-show="$store.ui.sidebarOpen || $store.ui.mobileDrawerOpen"
                          class="font-semibold text-[#1b1b18] dark:text-[#ededec] whitespace-nowrap transition-opacity duration-100"
                          x-transition:enter="transition ease-out duration-100"
                          x-transition:enter-start="opacity-0"
                          x-transition:enter-end="opacity-100"
                          x-transition:leave="transition ease-in duration-75"
                          x-transition:leave-start="opacity-100"
                          x-transition:leave-end="opacity-0">
                        AgVosbAI
                    </span>
                </div>

                {{-- New Chat Button (collapsed shows icon only) --}}
                <button @click="$store.app.createNewConversation()"
                        class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm font-medium text-[#1b1b18] dark:text-[#ededec] hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors"
                        :aria-label="$store.ui.sidebarOpen ? 'New chat' : 'New chat'"
                        :class="{ 'justify-center': !$store.ui.sidebarOpen && !$store.ui.mobileDrawerOpen }">
                    <svg class="w-5 h-5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    <span x-show="$store.ui.sidebarOpen || $store.ui.mobileDrawerOpen"
                          class="hidden lg:inline transition-opacity duration-100"
                          x-transition>New chat</span>
                </button>
            </div>

            {{-- Search --}}
            <div class="p-4 border-b border-gray-200 dark:border-gray-700 flex-shrink-0"
                 x-show="$store.ui.sidebarOpen || $store.ui.mobileDrawerOpen"
                 x-transition>
                <div class="relative">
                    <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-5 h-5 text-gray-400 dark:text-gray-500" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                    </svg>
                    <input id="search-input"
                           type="search"
                           x-model.debounce.300="$store.ui.searchQuery"
                           @keydown.enter="$store.app.searchConversations($store.ui.searchQuery)"
                           placeholder="Search conversations..."
                           class="w-full pl-10 pr-4 py-2 rounded-lg border border-gray-200 dark:border-gray-600 bg-white dark:bg-gray-900 text-[#1b1b18] dark:text-[#ededec] placeholder-gray-400 dark:placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-[#1749D8] focus:border-transparent"
                           aria-label="Search conversations"
                           autocomplete="off">
                    <button x-show="$store.ui.searchQuery"
                            @click="$store.ui.searchQuery = ''; $store.ui.searchResults = []"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 dark:hover:text-gray-300"
                            aria-label="Clear search">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>

            {{-- Conversation List --}}
            <div class="flex-1 overflow-y-auto min-h-0"
                 x-show="$store.ui.sidebarOpen || $store.ui.mobileDrawerOpen"
                 x-transition>
                <template x-if="$store.ui.searchQuery && $store.ui.searchResults.length === 0 && !$store.ui.isSearching">
                    <div class="p-8 text-center">
                        <svg class="mx-auto w-10 h-10 text-gray-300 dark:text-gray-600" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                        </svg>
                        <p class="mt-3 text-sm text-gray-500 dark:text-gray-400">No conversations found</p>
                        <p class="mt-1 text-xs text-gray-400 dark:text-gray-500">Try a different search term</p>
                    </div>
                </template>

                <template x-if="$store.ui.searchQuery && $store.ui.searchResults.length > 0">
                    <div class="px-4 py-2">
                        <h4 class="text-xs font-semibold text-gray-400 dark:text-gray-500 uppercase tracking-wider mb-2">Search Results</h4>
                    </div>
                    <ul class="divide-y divide-gray-200 dark:divide-gray-700" role="list">
                        <template x-for="result in $store.ui.searchResults" :key="result.messageId">
                            <li @click="$store.app.loadConversation(result.conversationId); $store.ui.closeMobileDrawer()"
                                class="px-4 py-3 hover:bg-gray-50 dark:hover:bg-gray-800 cursor-pointer transition-colors">
                                <p class="text-sm font-medium text-[#1b1b18] dark:text-[#ededec] truncate" x-text="result.conversationTitle"></p>
                                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400 line-clamp-2" x-text="result.content.slice(0, 120) + (result.content.length > 120 ? '...' : '')"></p>
                                <p class="mt-1 text-xs text-gray-400 dark:text-gray-500" x-text="new Date(result.timestamp).toLocaleDateString()"></p>
                            </li>
                        </template>
                    </ul>
                </template>

                <template x-if="!$store.ui.searchQuery || ($store.ui.searchQuery && $store.ui.searchResults.length === 0 && !$store.ui.isSearching)">
                    <template x-for="group in [
                        { key: 'today', label: 'Today', filter: (c) => new Date(c.updatedAt).toDateString() === new Date().toDateString() },
                        { key: 'yesterday', label: 'Yesterday', filter: (c) => {
                            const yesterday = new Date();
                            yesterday.setDate(yesterday.getDate() - 1);
                            return new Date(c.updatedAt).toDateString() === yesterday.toDateString();
                        }},
                        { key: 'week', label: 'Previous 7 Days', filter: (c) => {
                            const weekAgo = new Date();
                            weekAgo.setDate(weekAgo.getDate() - 7);
                            const updated = new Date(c.updatedAt);
                            return updated >= weekAgo && updated < new Date(new Date().setHours(0,0,0,0));
                        }},
                        { key: 'older', label: 'Older', filter: (c) => {
                            const weekAgo = new Date();
                            weekAgo.setDate(weekAgo.getDate() - 7);
                            return new Date(c.updatedAt) < weekAgo;
                        }}
                    ]" :key="group.key">
                        <template x-if="$store.app.conversations.filter(group.filter).length > 0">
                            <div class="px-4 py-2 border-t border-gray-100 dark:border-gray-800 first:border-t-0">
                                <h4 class="text-xs font-semibold text-gray-400 dark:text-gray-500 uppercase tracking-wider" x-text="group.label"></h4>
                            </div>
                            <ul class="divide-y divide-gray-200 dark:divide-gray-700" role="list">
                                <template x-for="conv in $store.app.conversations.filter(group.filter)" :key="conv.id">
                                    <li @click="$store.app.loadConversation(conv.id); $store.ui.closeMobileDrawer()"
                                        class="relative group px-4 py-3 hover:bg-gray-50 dark:hover:bg-gray-800 cursor-pointer transition-colors"
                                        :class="{ 'bg-gray-50 dark:bg-gray-800': $store.app.currentConversationId === conv.id }"
                                        role="button"
                                        tabindex="0"
                                        @keydown.enter="$store.app.loadConversation(conv.id); $store.ui.closeMobileDrawer()"
                                        @keydown.space.prevent="$store.app.loadConversation(conv.id); $store.ui.closeMobileDrawer()">
                                        {{-- Active indicator --}}
                                        <div x-show="$store.app.currentConversationId === conv.id"
                                             class="absolute left-0 top-0 bottom-0 w-1 bg-[#1749D8] dark:bg-[#13B8EE] rounded-r-lg"></div>

                                        <div class="flex items-start justify-between gap-2 min-w-0">
                                            <div class="min-w-0 flex-1"
                                                 x-show="$store.ui.sidebarOpen || $store.ui.mobileDrawerOpen"
                                                 x-transition>
                                                <p class="text-sm font-medium text-[#1b1b18] dark:text-[#ededec] truncate" x-text="conv.title"></p>
                                                <p class="mt-0.5 text-xs text-gray-400 dark:text-gray-500 truncate" x-text="new Date(conv.updatedAt).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })"></p>
                                            </div>

                                            {{-- Conversation actions menu (expanded only) --}}
                                            <div x-show="$store.ui.sidebarOpen || $store.ui.mobileDrawerOpen"
                                                 class="flex-shrink-0 opacity-0 group-hover:opacity-100 transition-opacity duration-150">
                                                <div class="relative" x-data="{ open: false }">
                                                    <button @click="open = !open"
                                                            @keydown.escape="open = false"
                                                            class="p-1.5 rounded-md text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors"
                                                            aria-label="Conversation options"
                                                            aria-expanded="false"
                                                            aria-haspopup="true">
                                                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.75a.75.75 0 110-1.5.75.75 0 010 1.5zM12 12.75a.75.75 0 110-1.5.75.75 0 010 1.5zM12 18.75a.75.75 0 110-1.5.75.75 0 010 1.5z" />
                                                        </svg>
                                                    </button>

                                                    <div x-show="open"
                                                         @click.outside="open = false"
                                                         x-transition:enter="transition ease-out duration-100"
                                                         x-transition:enter-start="opacity-0 transform translate-y-1"
                                                         x-transition:enter-end="opacity-100 transform translate-y-0"
                                                         x-transition:leave="transition ease-in duration-75"
                                                         x-transition:leave-start="opacity-100 transform translate-y-0"
                                                         x-transition:leave-end="opacity-0 transform translate-y-1"
                                                         class="absolute right-0 top-full mt-1 w-36 bg-white dark:bg-[#161615] border border-gray-200 dark:border-gray-700 rounded-lg shadow-lg py-1 z-20">
                                                        <button @click="open = false; $store.app.updateConversationTitle(conv.id, prompt('Rename conversation:', conv.title))"
                                                                class="w-full px-3 py-2 text-left text-sm text-[#1b1b18] dark:text-[#ededec] hover:bg-gray-100 dark:hover:bg-gray-800">
                                                            Rename
                                                        </button>
                                                        <hr class="my-1 border-gray-200 dark:border-gray-700">
                                                        <button @click="open = false; $store.app.deleteConversation(conv.id)"
                                                                class="w-full px-3 py-2 text-left text-sm text-red-600 dark:text-red-400 hover:bg-gray-100 dark:hover:bg-gray-800">
                                                            Delete
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </li>
                                </template>
                            </ul>
                        </template>
                    </template>

                    <template x-if="$store.app.conversations.length === 0 && !$store.ui.searchQuery">
                        <div class="p-8 text-center">
                            <svg class="mx-auto w-12 h-12 text-gray-300 dark:text-gray-600" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9.879 7.519l1.155-1.155a3.375 3.375 0 114.763 4.763l-1.155 1.155m-1.155-1.155l-1.155 1.155a3.375 3.375 0 11-4.763-4.763l1.155-1.155m0 0L21 21" />
                            </svg>
                            <h3 class="mt-4 text-sm font-medium text-[#1b1b18] dark:text-[#ededec]">No conversations yet</h3>
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Start a new chat to begin</p>
                        </div>
                    </template>
                </template>
            </div>

            {{-- Sidebar Footer - Settings & About --}}
            <div class="p-4 border-t border-gray-200 dark:border-gray-700 flex-shrink-0"
                 x-show="$store.ui.sidebarOpen || $store.ui.mobileDrawerOpen"
                 x-transition>
                <div class="flex items-center gap-2">
                    <button @click="$store.ui.openPreferences()"
                            class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm text-[#1b1b18] dark:text-[#ededec] hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors flex-1 text-left">
                        <svg class="w-5 h-5 flex-shrink-0 text-gray-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10.375 15.625a4.125 4.125 0 10-8.25 0 4.125 4.125 0 008.25 0zM4.5 18.75a6 6 0 0112 0v-2.22a4.125 4.125 0 10-12 0v2.22zm9.75-9.125a3 3 0 11-6 0 3 3 0 016 0zM19.5 9.531a6 6 0 010 11.938v-2.22a4.125 4.125 0 10-12 0v-2.22a6 6 0 0112 0z" />
                        </svg>
                        <span>Preferences</span>
                    </button>
                    <button @click="$store.ui.openAbout()"
                            class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm text-[#1b1b18] dark:text-[#ededec] hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors flex-1 text-left">
                        <svg class="w-5 h-5 flex-shrink-0 text-gray-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z" />
                        </svg>
                        <span>About</span>
                    </button>
                </div>
            </div>

        </aside>

        {{-- Main Content Area --}}
        <main class="flex-1 flex flex-col min-h-0 bg-[#FDFDFC] dark:bg-[#0a0a0a]">

            {{-- Top Header --}}
            <header class="h-16 flex items-center justify-between px-4 border-b border-gray-200 dark:border-gray-800 bg-white/80 dark:bg-[#161615]/80 backdrop-blur-sm flex-shrink-0 z-20">
                <div class="flex items-center gap-3">
                    {{-- Mobile sidebar toggle --}}
                    <button @click="$store.ui.openMobileDrawer()"
                            class="md:hidden p-2 rounded-lg text-gray-500 hover:text-gray-700 dark:hover:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors"
                            aria-label="Open sidebar"
                            aria-expanded="false">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                        </svg>
                    </button>

                    {{-- Desktop sidebar toggle --}}
                    <button @click="$store.ui.toggleSidebar()"
                            class="hidden md:flex p-2 rounded-lg text-gray-500 hover:text-gray-700 dark:hover:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors"
                            aria-label="Toggle sidebar"
                            :aria-expanded="$store.ui.sidebarOpen">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                        </svg>
                    </button>

                    {{-- Logo (collapsed sidebar) --}}
                    <div x-show="!$store.ui.sidebarOpen"
                         class="hidden md:flex items-center gap-2">
                        <div class="flex items-center justify-center w-7 h-7 rounded-lg bg-[#1749D8] dark:bg-[#13B8EE] text-white">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 011.242 7.244l-4.5 4.5a4.5 4.5 0 01-6.364-6.364l1.757-1.757m13.35-.622l1.757-1.757a4.5 4.5 0 00-6.364-6.364l-4.5 4.5a4.5 4.5 0 001.242 7.244" />
                            </svg>
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    {{-- Theme Toggle --}}
                    <div class="relative" x-data="{ open: false }">
                        <button @click="open = !open"
                                @keydown.escape="open = false"
                                class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm text-[#1b1b18] dark:text-[#ededec] hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors"
                                aria-label="Theme settings"
                                aria-expanded="false"
                                aria-haspopup="true">
                            <svg class="w-5 h-5" x-show="$store.ui.theme !== 'dark' && ($store.ui.theme !== 'system' || !$store.ui.isSystemDark)" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386l-1.591 1.591M21 12h-2.25m-.386 6.364l-1.591-1.591M12 18.75V21m-4.773-4.227l-1.591 1.591M5.25 12H3m4.227-4.227l-1.591-1.591M12 9.75a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z" />
                            </svg>
                            <svg class="w-5 h-5" x-show="$store.ui.theme === 'dark' || ($store.ui.theme === 'system' && $store.ui.isSystemDark)" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.718 9.718 0 0118 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.756 9.756 0 003 11.25C3 16.635 7.365 21 12.75 21a9.756 9.756 0 009.002-5.998z" />
                            </svg>
                        </button>

                        <div x-show="open"
                             @click.outside="open = false"
                             x-transition:enter="transition ease-out duration-100"
                             x-transition:enter-start="opacity-0 transform translate-y-1"
                             x-transition:enter-end="opacity-100 transform translate-y-0"
                             x-transition:leave="transition ease-in duration-75"
                             x-transition:leave-start="opacity-100 transform translate-y-0"
                             x-transition:leave-end="opacity-0 transform translate-y-1"
                             class="absolute right-0 top-full mt-1 w-44 bg-white dark:bg-[#161615] border border-gray-200 dark:border-gray-700 rounded-lg shadow-lg py-1 z-20">
                            <button @click="$store.ui.setTheme('light'); open = false"
                                    class="w-full px-3 py-2 text-left text-sm text-[#1b1b18] dark:text-[#ededec] hover:bg-gray-100 dark:hover:bg-gray-800 flex items-center gap-2"
                                    :class="{ 'font-medium': $store.ui.theme === 'light' }">
                                <svg x-show="$store.ui.theme === 'light'" class="w-4 h-4 text-[#1749D8] dark:text-[#13B8EE]" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                </svg>
                                <span>Light</span>
                            </button>
                            <button @click="$store.ui.setTheme('dark'); open = false"
                                    class="w-full px-3 py-2 text-left text-sm text-[#1b1b18] dark:text-[#ededec] hover:bg-gray-100 dark:hover:bg-gray-800 flex items-center gap-2"
                                    :class="{ 'font-medium': $store.ui.theme === 'dark' }">
                                <svg x-show="$store.ui.theme === 'dark'" class="w-4 h-4 text-[#1749D8] dark:text-[#13B8EE]" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                </svg>
                                <span>Dark</span>
                            </button>
                            <button @click="$store.ui.setTheme('system'); open = false"
                                    class="w-full px-3 py-2 text-left text-sm text-[#1b1b18] dark:text-[#ededec] hover:bg-gray-100 dark:hover:bg-gray-800 flex items-center gap-2"
                                    :class="{ 'font-medium': $store.ui.theme === 'system' }">
                                <svg x-show="$store.ui.theme === 'system'" class="w-4 h-4 text-[#1749D8] dark:text-[#13B8EE]" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                </svg>
                                <span>System</span>
                            </button>
                        </div>
                    </div>

                    {{-- New Chat Button (header) --}}
                    <button @click="$store.app.createNewConversation()"
                            class="hidden sm:flex items-center gap-2 px-3 py-2 rounded-lg text-sm font-medium text-white bg-[#1749D8] hover:bg-[#13B8EE] transition-colors"
                            aria-label="New conversation">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                        <span>New chat</span>
                    </button>
                </div>
            </header>

            {{-- Chat Area --}}
            <div class="flex-1 flex flex-col min-h-0 overflow-hidden">

                <div x-cloak
                     x-show="$store.app.initialized && $store.app.currentConversation && $store.app.currentConversation.messages.length === 0"
                     class="flex-1 flex flex-col min-h-0">
                    <div class="flex-1"></div>
                    @include('components.composer')
                </div>

                {{-- Active Conversation --}}
                <div x-cloak
                     x-show="$store.app.initialized && $store.app.currentConversation && $store.app.currentConversation.messages.length > 0"
                     x-transition:enter="transition ease-out duration-300"
                     x-transition:enter-start="opacity-0"
                     x-transition:enter-end="opacity-100"
                     x-transition:leave="transition ease-in duration-200"
                     x-transition:leave-start="opacity-100"
                     x-transition:leave-end="opacity-0"
                     class="flex-1 flex flex-col min-h-0">

                    {{-- Message List --}}
                    <div class="flex-1 overflow-y-auto p-4 space-y-6"
                         x-ref="messagesContainer"
                         role="log"
                         aria-live="polite"
                         aria-label="Conversation">

                        <template x-for="message in $store.app.currentConversation.messages" :key="message.id">
                            <div>
                            {{-- User Message --}}
                            <div x-show="message.role === 'user'"
                                 class="flex gap-3 justify-end"
                                 :class="{ 'opacity-60': message.status === 'error' }">
                                <div class="flex-1 max-w-[85%] lg:max-w-[70%]"></div>
                                <div class="flex flex-col items-end max-w-[85%] lg:max-w-[70%]">
                                    <div class="relative group">
                                        <div class="rounded-2xl bg-[#1749D8] dark:bg-[#13B8EE] text-white p-4 rounded-br-sm max-w-full">
                                            <div x-show="!$store.app.editingMessageId || $store.app.editingMessageId !== message.id"
                                                 class="prose prose-sm max-w-none text-white">
                                                <p class="whitespace-pre-wrap" x-text="message.content"></p>
                                            </div>
                                            <div x-show="$store.app.editingMessageId === message.id"
                                                 class="w-full">
                                                <textarea x-model="$store.app.editingContent"
                                                          @keydown.ctrl.enter="$store.app.saveEdit()"
                                                          @keydown.meta.enter="$store.app.saveEdit()"
                                                          @keydown.escape="$store.app.cancelEdit()"
                                                          class="w-full min-h-[60px] p-3 rounded-lg bg-white/10 border border-white/20 text-white text-sm resize-none focus:outline-none focus:ring-2 focus:ring-white/50"
                                                          rows="3"
                                                          aria-label="Edit message"></textarea>
                                                <div class="flex gap-2 mt-2 justify-end">
                                                    <button @click="$store.app.cancelEdit()"
                                                            class="px-3 py-1.5 text-sm text-white/70 hover:text-white transition-colors">Cancel</button>
                                                    <button @click="$store.app.saveEdit()"
                                                            class="px-3 py-1.5 text-sm font-medium text-white bg-white/20 hover:bg-white/30 rounded-lg transition-colors">Save</button>
                                                </div>
                                            </div>
                                        </div>

                                        {{-- Message Actions --}}
                                        <div class="absolute right-0 top-full mt-1 opacity-0 group-hover:opacity-100 transition-opacity duration-150 flex gap-1">
                                            <button @click="$store.app.startEdit(message.id)"
                                                    class="p-1.5 rounded-lg text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-gray-900 dark:hover:text-white transition-colors"
                                                    aria-label="Edit message"
                                                    :disabled="$store.app.isGenerating">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12L9 19.5m0 0l-4.5-4.5M9 19.5l4.5-4.5M18.75 4.5l-12 12" />
                                                </svg>
                                            </button>
                                            <button @click="$store.app.copyToClipboard(message.content)"
                                                    class="p-1.5 rounded-lg text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-gray-900 dark:hover:text-white transition-colors"
                                                    aria-label="Copy message">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125h-9.75a1.125 1.125 0 01-1.125-1.125V7.875c0-.621.504-1.125 1.125-1.125H6.75a9.06 9.06 0 00-1.5.375m13.5 9a11.25 11.25 0 01-7.742 3.25.75.75 0 01-.861-1.23.75.75 0 00-.861-1.23 9.75 9.75 0 00-3.18-6.375.75.75 0 011.06-1.06 8.25 8.25 0 017.898 0 .75.75 0 10-1.06-1.06 9.75 9.75 0 00-3.18 6.375.75.75 0 00.861 1.23.75.75 0 01-.861 1.23 11.25 11.25 0 01-7.742-3.25m0 0l-3-3m3 3l3-3" />
                                                </svg>
                                            </button>
                                            <button @click="$store.app.deleteMessage($store.app.currentConversationId, message.id)"
                                                    class="p-1.5 rounded-lg text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-red-600 dark:hover:text-red-400 transition-colors"
                                                    aria-label="Delete message">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79" />
                                                </svg>
                                            </button>
                                        </div>
                                    </div>
                                    <p class="mt-1 text-xs text-gray-400 dark:text-gray-500" x-text="new Date(message.timestamp).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })"></p>
                                </div>
                            </div>

                            {{-- Assistant Message --}}
                            <div x-show="message.role === 'assistant'"
                                 class="flex gap-3"
                                 :class="{ 'opacity-60': message.status === 'error' }">
                                <div class="flex-shrink-0 w-8 h-8 rounded-lg bg-gray-100 dark:bg-gray-800 flex items-center justify-center mt-1">
                                    <svg class="w-5 h-5 text-gray-500 dark:text-gray-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 011.242 7.244l-4.5 4.5a4.5 4.5 0 01-6.364-6.364l1.757-1.757m13.35-.622l1.757-1.757a4.5 4.5 0 00-6.364-6.364l-4.5 4.5a4.5 4.5 0 001.242 7.244" />
                                    </svg>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="relative group">
                                        {{-- Rendered Markdown --}}
                                        <div class="markdown-body prose prose-sm max-w-none dark:prose-invert"
                                             x-html="renderMarkdown(message.content)"
                                             :id="'msg-' + message.id"></div>

                                        {{-- Typing indicator --}}
                                        <div x-show="message.status === 'generating'"
                                             class="flex items-center gap-2 text-gray-500 dark:text-gray-400 py-2"
                                             aria-label="AI is generating response">
                                            <span class="typing-indicator" aria-hidden="true">
                                                <span></span><span></span><span></span>
                                            </span>
                                            <span class="text-sm">Generating...</span>
                                        </div>

                                        {{-- Error state --}}
                                        <div x-show="message.status === 'error'"
                                             class="flex items-center gap-2 text-red-600 dark:text-red-400 py-2">
                                            <svg class="w-5 h-5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                                            </svg>
                                            <span class="text-sm">Failed to generate response</span>
                                            <button @click="$store.app.retryMessage(message.id)"
                                                    class="ml-2 px-3 py-1 text-xs font-medium text-white bg-red-600 hover:bg-red-700 rounded-lg transition-colors"
                                                    :disabled="$store.app.isGenerating">
                                                Retry
                                            </button>
                                        </div>

                                        {{-- Message Actions --}}
                                        <div class="absolute right-0 top-full mt-1 opacity-0 group-hover:opacity-100 transition-opacity duration-150 flex gap-1">
                                            <button @click="$store.app.copyToClipboard(message.content)"
                                                    class="p-1.5 rounded-lg text-gray-500 hover:text-gray-700 dark:hover:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors"
                                                    aria-label="Copy response">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125h-9.75a1.125 1.125 0 01-1.125-1.125V7.875c0-.621.504-1.125 1.125-1.125H6.75a9.06 9.06 0 00-1.5.375m13.5 9a11.25 11.25 0 01-7.742 3.25.75.75 0 01-.861-1.23.75.75 0 00-.861-1.23 9.75 9.75 0 00-3.18-6.375.75.75 0 011.06-1.06 8.25 8.25 0 017.898 0 .75.75 0 10-1.06-1.06 9.75 9.75 0 00-3.18 6.375.75.75 0 00.861 1.23.75.75 0 01-.861 1.23 11.25 11.25 0 01-7.742-3.25m0 0l-3-3m3 3l3-3" />
                                                </svg>
                                            </button>
                                            <button @click="$store.app.regenerateMessage(message.id)"
                                                    class="p-1.5 rounded-lg text-gray-500 hover:text-gray-700 dark:hover:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors"
                                                    aria-label="Regenerate response"
                                                    :disabled="$store.app.isGenerating">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" />
                                                </svg>
                                            </button>
                                        </div>
                                    </div>
                                    <p class="mt-1 text-xs text-gray-400 dark:text-gray-500" x-text="new Date(message.timestamp).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })"></p>
                                </div>
                            </div>
                            </div>
                        </template>

                        {{-- Typing indicator while generating --}}
                        <div x-show="$store.app.isGenerating && (!$store.app.currentConversation.messages.length || $store.app.currentConversation.messages[$store.app.currentConversation.messages.length - 1].role !== 'assistant' || $store.app.currentConversation.messages[$store.app.currentConversation.messages.length - 1].status === 'completed')"
                             class="flex gap-3 animate-pulse">
                            <div class="flex-shrink-0 w-8 h-8 rounded-lg bg-gray-100 dark:bg-gray-800 flex items-center justify-center">
                                <svg class="w-5 h-5 text-gray-500 dark:text-gray-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 011.242 7.244l-4.5 4.5a4.5 4.5 0 01-6.364-6.364l1.757-1.757m13.35-.622l1.757-1.757a4.5 4.5 0 00-6.364-6.364l-4.5 4.5a4.5 4.5 0 001.242 7.244" />
                                </svg>
                            </div>
                            <div class="flex-1">
                                <div class="rounded-2xl bg-gray-100 dark:bg-gray-800 p-4 rounded-bl-sm max-w-[85%] lg:max-w-[70%]">
                                    <div class="flex items-center gap-2 text-gray-500 dark:text-gray-400">
                                        <span class="typing-indicator" aria-hidden="true">
                                            <span></span><span></span><span></span>
                                        </span>
                                        <span class="text-sm">AI is thinking...</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>

                    {{-- Composer --}}
                    @include('components.composer')

                </div>

            </div>
        </main>

    </div>

    {{-- Preferences Dialog --}}
    <div x-cloak
         x-show="$store.ui.showPreferences"
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div @click="$store.ui.closePreferences()"
             class="fixed inset-0 bg-black/50 backdrop-blur-sm"></div>
        <div class="relative bg-white dark:bg-[#161615] rounded-lg border border-gray-200 dark:border-gray-700 w-full max-w-md shadow-lg p-6"
             @click.prevent
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 transform scale-95"
             x-transition:enter-end="opacity-100 transform scale-100"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100 transform scale-100"
             x-transition:leave-end="opacity-0 transform scale-95">
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-lg font-semibold text-[#1b1b18] dark:text-[#ededec]">Preferences</h2>
                <button @click="$store.ui.closePreferences()"
                        class="p-1 rounded-lg text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors"
                        aria-label="Close preferences">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            {{-- Appearance --}}
            <div class="mb-8">
                <h3 class="text-sm font-semibold text-[#1b1b18] dark:text-[#ededec] mb-4">Appearance</h3>
                <div class="space-y-3">
                    <label class="flex items-center gap-3 p-3 rounded-lg border border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800 cursor-pointer transition-colors"
                           :class="{ 'border-[#1749D8] dark:border-[#13B8EE] bg-[#1749D8]/5 dark:bg-[#13B8EE]/5': $store.ui.theme === 'light' }">
                        <input type="radio" name="theme" value="light"
                               @change="$store.ui.setTheme('light')"
                               :checked="$store.ui.theme === 'light'"
                               class="w-4 h-4 accent-[#1749D8] dark:accent-[#13B8EE] border-gray-300 focus:ring-[#1749D8] focus:ring-offset-0">
                        <div class="flex-1">
                            <p class="text-sm font-medium text-[#1b1b18] dark:text-[#ededec]">Light</p>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Always use light theme</p>
                        </div>
                    </label>
                    <label class="flex items-center gap-3 p-3 rounded-lg border border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800 cursor-pointer transition-colors"
                           :class="{ 'border-[#1749D8] dark:border-[#13B8EE] bg-[#1749D8]/5 dark:bg-[#13B8EE]/5': $store.ui.theme === 'dark' }">
                        <input type="radio" name="theme" value="dark"
                               @change="$store.ui.setTheme('dark')"
                               :checked="$store.ui.theme === 'dark'"
                               class="w-4 h-4 accent-[#1749D8] dark:accent-[#13B8EE] border-gray-300 focus:ring-[#1749D8] focus:ring-offset-0">
                        <div class="flex-1">
                            <p class="text-sm font-medium text-[#1b1b18] dark:text-[#ededec]">Dark</p>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Always use dark theme</p>
                        </div>
                    </label>
                    <label class="flex items-center gap-3 p-3 rounded-lg border border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800 cursor-pointer transition-colors"
                           :class="{ 'border-[#1749D8] dark:border-[#13B8EE] bg-[#1749D8]/5 dark:bg-[#13B8EE]/5': $store.ui.theme === 'system' }">
                        <input type="radio" name="theme" value="system"
                               @change="$store.ui.setTheme('system')"
                               :checked="$store.ui.theme === 'system'"
                               class="w-4 h-4 accent-[#1749D8] dark:accent-[#13B8EE] border-gray-300 focus:ring-[#1749D8] focus:ring-offset-0">
                        <div class="flex-1">
                            <p class="text-sm font-medium text-[#1b1b18] dark:text-[#ededec]">System</p>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Match system preference</p>
                        </div>
                    </label>
                </div>
            </div>

            {{-- Conversation Management --}}
            <div class="mb-8">
                <h3 class="text-sm font-semibold text-[#1b1b18] dark:text-[#ededec] mb-4">Conversation Data</h3>
                <div class="space-y-3">
                    <button @click="$store.app.deleteConversation($store.app.currentConversationId); $store.ui.closePreferences()"
                            class="w-full flex items-center gap-3 p-3 rounded-lg border border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors text-left"
                            :disabled="!$store.app.currentConversation || $store.app.conversations.length <= 1">
                        <svg class="w-5 h-5 text-red-600 dark:text-red-400 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79" />
                        </svg>
                        <div>
                            <p class="text-sm font-medium text-red-600 dark:text-red-400">Clear Current Conversation</p>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Delete all messages in the current chat</p>
                        </div>
                    </button>
                    <button @click="$store.app.clearAllConversations(); $store.ui.closePreferences()"
                            class="w-full flex items-center gap-3 p-3 rounded-lg border border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors text-left"
                            :disabled="$store.app.conversations.length === 0">
                        <svg class="w-5 h-5 text-red-600 dark:text-red-400 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79" />
                        </svg>
                        <div>
                            <p class="text-sm font-medium text-red-600 dark:text-red-400">Clear All Conversations</p>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Permanently delete all chat history</p>
                        </div>
                    </button>
                </div>
            </div>

            {{-- Privacy --}}
            <div>
                <h3 class="text-sm font-semibold text-[#1b1b18] dark:text-[#ededec] mb-4">Privacy</h3>
                <div class="text-sm text-gray-600 dark:text-gray-400 space-y-3">
                    <p>This application does not require you to create an account. Conversations are associated with an anonymous browser session.</p>
                    <p>Conversation persistence depends on the application's retention policy. Clearing browser data or using another device may prevent automatic conversation recovery.</p>
                    <p class="text-red-600 dark:text-red-400 font-medium">Avoid submitting sensitive personal information.</p>
                </div>
            </div>
        </div>
    </div>

    {{-- About Dialog --}}
    <div x-cloak
         x-show="$store.ui.showAbout"
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div @click="$store.ui.closeAbout()"
             class="fixed inset-0 bg-black/50 backdrop-blur-sm"></div>
        <div class="relative bg-white dark:bg-[#161615] rounded-lg border border-gray-200 dark:border-gray-700 w-full max-w-md shadow-lg p-6"
             @click.prevent
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 transform scale-95"
             x-transition:enter-end="opacity-100 transform scale-100"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100 transform scale-100"
             x-transition:leave-end="opacity-0 transform scale-95">
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-lg font-semibold text-[#1b1b18] dark:text-[#ededec]">About</h2>
                <button @click="$store.ui.closeAbout()"
                        class="p-1 rounded-lg text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors"
                        aria-label="Close about">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="text-center mb-6">
                <img src="{{ asset('images/agvosbai.jpg') }}" alt="AgVosbAI logo" class="mx-auto h-24 w-24 rounded-2xl bg-white object-contain shadow-md">
            </div>

            <div class="text-center mb-6">
                <h3 class="text-xl font-semibold text-[#1b1b18] dark:text-[#ededec]">AgVosbAI</h3>
                <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">Version 1.0.0</p>
            </div>

            <div class="space-y-3 text-sm text-gray-600 dark:text-gray-400">
                <p>A modern, responsive AI chat interface built with Laravel, Alpine.js, and Tailwind CSS.</p>
                <p>Supports markdown rendering, code syntax highlighting, and AI-powered responses from the configured provider.</p>
                <p class="pt-3 border-t border-gray-200 dark:border-gray-700">© {{ date('Y') }} AgVosbAI. All rights reserved.</p>
            </div>
        </div>
    </div>
@endsection
