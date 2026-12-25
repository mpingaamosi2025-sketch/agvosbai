@extends('layouts.app')

@section('content')
<div class="min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full space-y-8">
        <div>
            <h2 class="mt-6 text-center text-3xl font-bold text-[#1b1b18]">
                Create your account
            </h2>
        </div>
        <form class="mt-8 space-y-6" method="POST" action="{{ route('register') }}">
            @csrf

            <div class="rounded-md shadow-sm -space-y-px">
                <div>
                    <label for="name" class="sr-only">Name</label>
                    <input id="name" name="name" type="text" required
                        class="appearance-none rounded-none relative block w-full px-3 py-2 border border-gray-300 placeholder-gray-500 text-gray-900 rounded-t-md focus:outline-none focus:ring-[#F53003] focus:border-[#F53003] focus:z-10 sm:text-sm"
                        placeholder="Full name" value="{{ old('name') }}">
                </div>
                <div>
                    <label for="email" class="sr-only">Email address</label>
                    <input id="email" name="email" type="email" required
                        class="appearance-none rounded-none relative block w-full px-3 py-2 border border-gray-300 placeholder-gray-500 text-gray-900 rounded-t-md focus:outline-none focus:ring-[#F53003] focus:border-[#F53003] focus:z-10 sm:text-sm"
                        placeholder="Email address" value="{{ old('email') }}">
                </div>
                <div>
                    <label for="password" class="sr-only">Password</label>
                    <input id="password" name="password" type="password" required
                        class="appearance-none rounded-none relative block w-full px-3 py-2 border border-gray-300 placeholder-gray-500 text-gray-900 rounded-b-md focus:outline-none focus:ring-[#F53003] focus:border-[#F53003] focus:z-10 sm:text-sm"
                        placeholder="Choose a password" value="*">
                </div>
                <div>
                    <label for="password_confirmation" class="sr-only">Confirm password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required
                        class="appearance-none rounded-none relative block w-full px-3 py-2 border border-gray-300 placeholder-gray-500 text-gray-900 rounded-b-md focus:outline-none focus:ring-[#F53003] focus:border-[#F53003] focus:z-10 sm:text-sm"
                        placeholder="Confirm password" value="*">
                </div>
            </div>

            <div class="text-sm">
                <p>By creating an account you agree to our <a class="font-medium text-[#F53003] hover:text-[#f61500]" href="#">terms of service</a> and <a class="font-medium text-[#F53003] hover:text-[#f61500]" href="#">privacy policy</a>.</p>
            </div>

            <div>
                <button type="submit"
                    class="group relative w-full flex justify-center py-2 px-4 border border-transparent text-sm font-medium rounded-md text-white bg-[#F53003] hover:bg-[#f61500] focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#F53003]">
                    Create account
                </button>
            </div>
        </form>

        <p class="text-center text-sm text-gray-600">
            Already have an account? <a class="font-medium text-[#F53003] hover:text-[#f61500]" href="{{ route('login') }}">Log in</a>
        </p>
    </div>
</div>
@endsection