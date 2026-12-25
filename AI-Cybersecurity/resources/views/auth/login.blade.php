@extends('layouts.app')

@section('content')
<div class="flex min-h-screen items-center justify-center bg-[#FDFDFC] px-4 py-4 dark:bg-[#0a0a0a]">
    <div class="w-full max-w-md rounded-2xl border border-gray-200 bg-white p-5 shadow-xl dark:border-gray-700 dark:bg-[#161615] sm:p-6">
        <div class="mb-5 text-center">
            <div class="mx-auto mb-3 h-16 w-16 rounded-2xl bg-gradient-to-br from-cyan-400 via-blue-600 to-violet-600 p-1 shadow-lg">
                <div class="flex h-full w-full items-center justify-center overflow-hidden rounded-[1.1rem] bg-white p-1">
                    <img src="{{ asset('images/agvosbai.jpg') }}" alt="AgVosbAI" class="h-full w-full object-contain">
                </div>
            </div>
            <p class="mb-2 text-xs font-semibold uppercase tracking-[0.2em] text-blue-700 dark:text-cyan-300">AgVosbAI · Administration</p>
            <h1 class="text-2xl font-semibold text-[#1b1b18] dark:text-[#ededec] sm:text-3xl">Sign in to your account</h1>
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Manage AI providers and model settings.</p>
        </div>

        <form class="space-y-4" method="POST" action="{{ route('login') }}">
            @csrf

            @if ($errors->any())
                <div role="alert" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-900/60 dark:bg-red-950/40 dark:text-red-300">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <div>
                <label for="email" class="mb-1.5 block text-sm font-medium text-[#1b1b18] dark:text-[#ededec]">Email address</label>
                <input id="email" name="email" type="email" autocomplete="email" required
                    class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-[#1b1b18] placeholder-gray-400 focus:border-transparent focus:outline-none focus:ring-2 focus:ring-[#1749D8] dark:border-gray-600 dark:bg-[#0a0a0a] dark:text-[#ededec] dark:placeholder-gray-500 dark:focus:ring-[#13B8EE]"
                    placeholder="you@example.com" value="{{ old('email') }}">
            </div>

            <div>
                <label for="password" class="mb-1.5 block text-sm font-medium text-[#1b1b18] dark:text-[#ededec]">Password</label>
                <input id="password" name="password" type="password" autocomplete="current-password" required
                    class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-[#1b1b18] placeholder-gray-400 focus:border-transparent focus:outline-none focus:ring-2 focus:ring-[#1749D8] dark:border-gray-600 dark:bg-[#0a0a0a] dark:text-[#ededec] dark:placeholder-gray-500 dark:focus:ring-[#13B8EE]"
                    placeholder="Enter your password">
            </div>

            <div class="flex items-center justify-between gap-3">
                <label for="remember" class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-300">
                    <input id="remember" name="remember" type="checkbox"
                        class="h-4 w-4 rounded border-gray-300 accent-[#1749D8] focus:ring-[#1749D8] dark:border-gray-600 dark:accent-[#13B8EE]">
                    Remember me
                </label>

                <a class="text-sm font-medium text-[#1749D8] hover:text-[#13B8EE] dark:text-cyan-300 dark:hover:text-cyan-200" href="{{ route('password.request') }}">
                    Forgot your password?
                </a>
            </div>

            <button type="submit"
                class="w-full rounded-lg bg-gradient-to-r from-[#1749D8] to-[#13B8EE] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:brightness-110 focus:outline-none focus:ring-2 focus:ring-[#1749D8] focus:ring-offset-2 dark:focus:ring-offset-[#161615]">
                Sign in
            </button>
        </form>

        <p class="mt-4 text-center text-sm text-gray-500 dark:text-gray-400">
            Need an account? Contact your administrator.
            <a href="{{ route('chat') }}" class="mt-2 block font-medium text-[#1749D8] hover:text-[#13B8EE] dark:text-cyan-300 dark:hover:text-cyan-200">
                Back to AgVosbAI
            </a>
    </div>
</div>
@endsection
