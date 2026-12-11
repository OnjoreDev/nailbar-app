<x-guest-layout>
    <div class="mb-6">
        <h2 class="text-xl font-bold text-gray-900">
            {{ __('Welcome back!') }}
        </h2>
        <p class="mt-1 text-sm text-gray-500">
            {{ __('Sign in with your email and password to continue.') }}
        </p>
    </div>

    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-5">
        @csrf

        <!-- Email Address -->
        <div>
            <label for="email" class="block font-medium text-sm text-gray-700">
                {{ __('Email') }}
            </label>
            <input id="email"
                   type="email"
                   name="email"
                   value="{{ old('email') }}"
                   required
                   autofocus
                   autocomplete="username"
                   placeholder="you@example.com"
                   class="mt-1.5 block w-full px-3.5 py-2.5 text-sm border-gray-300 text-gray-900 focus:border-pink-500 focus:ring-pink-500 rounded-lg shadow-sm">
            @error('email')
                <p class="text-red-600 text-xs mt-1.5">{{ $message }}</p>
            @enderror
        </div>

        <!-- Password -->
        <div>
            <label for="password" class="block font-medium text-sm text-gray-700">
                {{ __('Password') }}
            </label>
            <input id="password"
                   type="password"
                   name="password"
                   required
                   autocomplete="current-password"
                   placeholder="••••••••"
                   class="mt-1.5 block w-full px-3.5 py-2.5 text-sm border-gray-300 text-gray-900 focus:border-pink-500 focus:ring-pink-500 rounded-lg shadow-sm">
            @error('password')
                <p class="text-red-600 text-xs mt-1.5">{{ $message }}</p>
            @enderror
        </div>

        <!-- Remember Me & Forgot Password -->
        <div class="flex items-center justify-between pt-1">
            <label for="remember_me" class="inline-flex items-center cursor-pointer">
                <input id="remember_me"
                       type="checkbox"
                       name="remember"
                       class="rounded border-gray-300 text-pink-600 shadow-sm focus:ring-pink-500">
                <span class="ms-2 text-sm text-gray-600">{{ __('Remember me') }}</span>
            </label>

            @if (Route::has('password.request'))
                <a href="{{ route('password.request') }}" class="text-sm font-medium text-pink-600 hover:text-pink-500 rounded focus:outline-none focus:ring-2 focus:ring-pink-500">
                    {{ __('Forgot password?') }}
                </a>
            @endif
        </div>

        <!-- Submit Button -->
        <div class="pt-2">
            <button type="submit" class="w-full inline-flex items-center justify-center px-4 py-2.5 bg-gradient-to-r from-pink-600 to-rose-500 hover:from-pink-500 hover:to-rose-400 active:from-pink-700 active:to-rose-600 border border-transparent rounded-lg font-semibold text-xs text-white uppercase tracking-widest shadow-sm focus:outline-none focus:ring-2 focus:ring-pink-500 focus:ring-offset-2 transition ease-in-out duration-150">
                {{ __('Log in') }}
            </button>
        </div>

        @if (Route::has('register'))
            <p class="pt-2 text-center text-sm text-gray-600">
                {{ __("Don't have an account?") }}
                <a href="{{ route('register') }}" class="font-medium text-pink-600 hover:text-pink-500">
                    {{ __('Create one') }}
                </a>
            </p>
        @endif
    </form>
</x-guest-layout>