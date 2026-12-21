<x-guest-layout>
    <div class="flex flex-col gap-2">
        <p class="text-sm font-semibold text-violet-600 dark:text-violet-400">Create account</p>
        <h2 class="text-3xl font-bold text-slate-950 dark:text-white">Join Yoo Chat</h2>
        <p class="text-sm text-slate-500 dark:text-slate-400">Set up your profile and start chatting in seconds.</p>
    </div>

    <form method="POST" action="{{ route('register') }}" class="mt-6 flex flex-col gap-5">
        @csrf

        <div class="flex flex-col gap-2">
            <x-input-label for="name" :value="__('Name')" />
            <x-text-input
                id="name"
                class="block w-full"
                type="text"
                name="name"
                :value="old('name')"
                required
                autofocus
                autocomplete="name"
                placeholder="Your name"
            />
            <x-input-error :messages="$errors->get('name')" />
        </div>

        <div class="flex flex-col gap-2">
            <x-input-label for="email" :value="__('Email address')" />
            <x-text-input
                id="email"
                class="block w-full"
                type="email"
                name="email"
                :value="old('email')"
                required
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
                    autocomplete="new-password"
                    placeholder="Create a password"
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

        <div class="flex flex-col gap-2">
            <x-input-label for="password_confirmation" :value="__('Confirm Password')" />
            <div class="relative">
                <x-text-input
                    id="password_confirmation"
                    class="block w-full pr-16"
                    type="password"
                    name="password_confirmation"
                    required
                    autocomplete="new-password"
                    placeholder="Repeat your password"
                />
                <button
                    type="button"
                    data-password-toggle="password_confirmation"
                    class="absolute right-3 top-1/2 -translate-y-1/2 text-xs font-semibold text-violet-600 hover:text-violet-800 dark:text-violet-400"
                    aria-label="Show password confirmation"
                >
                    Show
                </button>
            </div>
            <x-input-error :messages="$errors->get('password_confirmation')" />
        </div>

        <button type="submit" class="flex h-12 w-full items-center justify-center rounded-xl bg-violet-700 px-5 text-sm font-semibold text-white shadow-lg shadow-violet-700/20 transition hover:bg-violet-800 focus:outline-none focus:ring-2 focus:ring-violet-500 focus:ring-offset-2 dark:focus:ring-offset-slate-900">
            {{ __('Create account') }}
        </button>

        <p class="text-center text-sm text-slate-600 dark:text-slate-400">
            Already have an account?
            <a href="{{ route('login') }}" class="font-semibold text-violet-600 hover:text-violet-800 dark:text-violet-400">
                Sign in
            </a>
        </p>
    </form>
</x-guest-layout>
