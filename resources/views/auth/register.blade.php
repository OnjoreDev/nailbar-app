<x-guest-layout>
    <div class="mb-6">
        <h2 class="text-xl font-bold text-gray-900">
            {{ __('Create your account') }}
        </h2>
        <p class="mt-1 text-sm text-gray-500">
            {{ __('Fill in your details below to get started.') }}
        </p>
    </div>

    <form method="POST" action="{{ route('register') }}" class="space-y-5">
        @csrf

        <!-- Name -->
        <div>
            <label for="name" class="block font-medium text-sm text-gray-700">
                {{ __('Name') }}
            </label>
            <input id="name"
                   type="text"
                   name="name"
                   value="{{ old('name') }}"
                   required
                   autofocus
                   autocomplete="name"
                   placeholder="Your full name"
                   class="mt-1.5 block w-full px-3.5 py-2.5 text-sm border-gray-300 text-gray-900 focus:border-pink-500 focus:ring-pink-500 rounded-lg shadow-sm">
            @error('name')
                <p class="text-red-600 text-xs mt-1.5">{{ $message }}</p>
            @enderror
        </div>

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
                   autocomplete="new-password"
                   placeholder="••••••••"
                   class="mt-1.5 block w-full px-3.5 py-2.5 text-sm border-gray-300 text-gray-900 focus:border-pink-500 focus:ring-pink-500 rounded-lg shadow-sm">
            @error('password')
                <p class="text-red-600 text-xs mt-1.5">{{ $message }}</p>
            @enderror
        </div>

        <!-- Confirm Password -->
        <div>
            <label for="password_confirmation" class="block font-medium text-sm text-gray-700">
                {{ __('Confirm Password') }}
            </label>
            <input id="password_confirmation"
                   type="password"
                   name="password_confirmation"
                   required
                   autocomplete="new-password"
                   placeholder="••••••••"
                   class="mt-1.5 block w-full px-3.5 py-2.5 text-sm border-gray-300 text-gray-900 focus:border-pink-500 focus:ring-pink-500 rounded-lg shadow-sm">
            @error('password_confirmation')
                <p class="text-red-600 text-xs mt-1.5">{{ $message }}</p>
            @enderror
        </div>

        <!-- Submit Button -->
        <div class="pt-2">
            <button type="submit" class="w-full inline-flex items-center justify-center px-4 py-2.5 bg-gradient-to-r from-pink-600 to-rose-500 hover:from-pink-500 hover:to-rose-400 active:from-pink-700 active:to-rose-600 border border-transparent rounded-lg font-semibold text-xs text-white uppercase tracking-widest shadow-sm focus:outline-none focus:ring-2 focus:ring-pink-500 focus:ring-offset-2 transition ease-in-out duration-150">
                {{ __('Register') }}
            </button>
        </div>

        @if (Route::has('login'))
            <p class="pt-2 text-center text-sm text-gray-600">
                {{ __('Already registered?') }}
                <a href="{{ route('login') }}" class="font-medium text-pink-600 hover:text-pink-500">
                    {{ __('Log in') }}
                </a>
            </p>
        @endif
    </form>
</x-guest-layout>