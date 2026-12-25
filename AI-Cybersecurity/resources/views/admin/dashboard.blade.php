@extends('layouts.app')

@section('content')
<div class="min-h-full bg-[#FDFDFC] px-4 py-6 text-[#1b1b18] dark:bg-[#0a0a0a] dark:text-[#ededec] sm:px-6 sm:py-8">
    <div class="mx-auto max-w-7xl">
        <div class="mb-8 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-3">
                <div class="h-14 w-14 shrink-0 rounded-2xl bg-gradient-to-br from-cyan-400 via-blue-600 to-violet-600 p-0.5 shadow-sm">
                    <img src="{{ asset('images/agvosbai.jpg') }}" alt="AgVosbAI" class="h-full w-full rounded-[0.9rem] bg-white object-contain p-0.5">
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-blue-700 dark:text-cyan-300">AgVosbAI · Administration</p>
                    <h1 class="mt-1 text-2xl font-semibold sm:text-3xl">Admin Dashboard</h1>
                </div>
            </div>
            <a href="{{ route('chat') }}" class="self-start rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-[#1b1b18] transition hover:bg-gray-50 dark:border-gray-600 dark:text-[#ededec] dark:hover:bg-gray-800 sm:self-auto">
                Back to chat
            </a>
        </div>

        <div class="grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-3">
            <section class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-[#161615]">
                <h2 class="mb-5 text-lg font-semibold">Quick Stats</h2>
                <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Total AI Models</p>
                    <p class="mt-1 text-3xl font-semibold text-[#1749D8] dark:text-cyan-300">{{ $stats['total_models'] }}</p>
                </div>
                <div class="mt-5 border-t border-gray-200 pt-4 dark:border-gray-700">
                    <p class="text-sm text-gray-500 dark:text-gray-400">Active Models</p>
                    <p class="mt-1 text-3xl font-semibold text-green-600 dark:text-green-400">{{ $stats['active_models'] }}</p>
                </div>
            </section>

            <section class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-[#161615]">
                <h2 class="mb-3 text-lg font-semibold">Configuration</h2>
                @if($stats['total_models'] > 0)
                    <p class="text-sm leading-6 text-gray-600 dark:text-gray-300">{{ $stats['active_models'] }} of {{ $stats['total_models'] }} models are active.</p>
                @else
                    <p class="text-sm leading-6 text-gray-600 dark:text-gray-300">No configuration yet. Add your first AI model below.</p>
                @endif
            </section>

            <section class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-[#161615]">
                <h2 class="mb-3 text-lg font-semibold">Default Model</h2>
                @php
                    $default = \App\Models\AiModelConfig::default()->first();
                @endphp
                @if($default)
                    <p class="break-words text-sm leading-6 text-gray-600 dark:text-gray-300"><strong class="text-[#1b1b18] dark:text-[#ededec]">{{ $default->name }}</strong> ({{ $default->provider }}/{{ $default->model }})</p>
                @else
                    <p class="text-sm leading-6 text-gray-500 dark:text-gray-400">No default model set.</p>
                @endif
            </section>
        </div>

        <div class="mt-8">
            <a href="{{ route('admin.configs') }}" class="inline-flex items-center gap-2 rounded-lg bg-gradient-to-r from-[#1749D8] to-[#13B8EE] px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:brightness-110 focus:outline-none focus:ring-2 focus:ring-[#1749D8] focus:ring-offset-2 dark:focus:ring-offset-[#0a0a0a]">
                Manage AI Models
                <span aria-hidden="true">→</span>
            </a>
        </div>
    </div>
</div>
@endsection
