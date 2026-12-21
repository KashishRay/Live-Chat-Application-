<x-guest-layout>
    <div class="flex flex-col gap-2">
        <p class="text-sm font-semibold text-violet-600 dark:text-violet-400">Welcome back</p>
        <h2 class="text-3xl font-bold text-slate-950 dark:text-white">Sign in to Yoo Chat</h2>
        <p class="text-sm text-slate-500 dark:text-slate-400">Enter your details to continue to your conversations.</p>
    </div>

    <x-auth-session-status class="mt-5" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="mt-6 flex flex-col gap-5">
        @csrf

        <div class="flex flex-col gap-2">
            <x-input-label for="email" :value="__('Email address')" />
            <x-text-input
                id="email"
                class="block w-full"
                type="email"
                name="email"
                :value="old('email')"
                required
                autofocus
                autocomplete="username"
                placeholder="you@example.com"
            />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <div class="flex flex-col gap-2">
            <x-input-label for="password" :value="__('Password')" />
            <div class="relative">
                <x-text-input
                    id="password"
                    class="block w-full pr-16"
                    type="password"
                    name="password"
                    required
                    autocomplete="current-password"
                    placeholder="Enter your password"
                />
                <button
                    type="button"
                    data-password-toggle="password"
                    class="absolute right-3 top-1/2 -translate-y-1/2 text-xs font-semibold text-violet-600 hover:text-violet-800 dark:text-violet-400"
                    aria-label="Show password"
                >
                    Show
                </button>
            </div>
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <div class="flex items-center justify-between gap-4">
            <label for="remember_me" class="flex items-center gap-2 text-sm text-slate-600 dark:text-slate-300">
                <input
                    id="remember_me"
                    type="checkbox"
                    class="rounded border-slate-300 text-violet-600 shadow-sm focus:ring-violet-500 dark:border-slate-700 dark:bg-slate-800"
                    name="remember"
                >
                <span>{{ __('Remember me') }}</span>
            </label>

            @if (Route::has('password.request'))
                <a class="text-sm font-semibold text-violet-600 hover:text-violet-800 dark:text-violet-400" href="{{ route('password.request') }}">
                    {{ __('Forgot your password?') }}
                </a>
            @endif
        </div>

        <button type="submit" class="flex h-12 w-full items-center justify-center rounded-xl bg-violet-700 px-5 text-sm font-semibold text-white shadow-lg shadow-violet-700/20 transition hover:bg-violet-800 focus:outline-none focus:ring-2 focus:ring-violet-500 focus:ring-offset-2 dark:focus:ring-offset-slate-900">
            {{ __('Sign in') }}
        </button>

        <p class="text-center text-sm text-slate-600 dark:text-slate-400">
            New to Yoo Chat?
            <a href="{{ route('register') }}" class="font-semibold text-violet-600 hover:text-violet-800 dark:text-violet-400">
                Create an account
            </a>
        </p>
    </form>
</x-guest-layout>
