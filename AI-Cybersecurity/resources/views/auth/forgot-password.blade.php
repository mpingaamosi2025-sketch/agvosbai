@extends('layouts.app')

@section('content')
<div class="flex min-h-screen items-center justify-center bg-[#FDFDFC] px-4 py-10 dark:bg-[#0a0a0a]">
    <div class="w-full max-w-md rounded-2xl border border-gray-200 bg-white p-6 shadow-xl dark:border-gray-700 dark:bg-[#161615] sm:p-8">
        <div class="mb-8 text-center">
            <div class="mx-auto mb-5 h-16 w-16 rounded-2xl bg-gradient-to-br from-cyan-400 via-blue-600 to-violet-600 p-1 shadow-md">
                <div class="flex h-full w-full items-center justify-center overflow-hidden rounded-[1.1rem] bg-white p-1">
                    <img src="{{ asset('images/agvosbai.jpg') }}" alt="AgVosbAI" class="h-full w-full object-contain">
                </div>
            </div>
            <p class="mb-2 text-xs font-semibold uppercase tracking-[0.18em] text-blue-700 dark:text-cyan-300">AgVosbAI · Account support</p>
            <h1 class="text-2xl font-semibold text-[#1b1b18] dark:text-[#ededec]">Forgot your password?</h1>
            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">Enter your email address and we will email you a password reset link.</p>
        </div>

        @if (session('status'))
            <div role="status" class="mb-5 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800 dark:border-green-900/60 dark:bg-green-950/40 dark:text-green-300">
                {{ session('status') }}
            </div>
        @endif

        <form class="space-y-5" method="POST" action="{{ route('password.email') }}">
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
                    class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-[#1b1b18] placeholder-gray-400 focus:border-transparent focus:outline-none focus:ring-2 focus:ring-[#1749D8] dark:border-gray-600 dark:bg-[#0a0a0a] dark:text-[#ededec] dark:placeholder-gray-500 dark:focus:ring-[#13B8EE]"
                    placeholder="you@example.com" value="{{ old('email') }}">
            </div>

            <button type="submit" class="w-full rounded-lg bg-gradient-to-r from-[#1749D8] to-[#13B8EE] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:brightness-110 focus:outline-none focus:ring-2 focus:ring-[#1749D8] focus:ring-offset-2 dark:focus:ring-offset-[#161615]">
                Send reset link
            </button>
        </form>

        <a class="mt-6 block text-center text-sm font-medium text-[#1749D8] hover:text-[#13B8EE] dark:text-cyan-300 dark:hover:text-cyan-200" href="{{ route('login') }}">
            Back to sign in
        </a>
    </div>
</div>
@endsection
