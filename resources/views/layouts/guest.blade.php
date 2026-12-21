<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ config('app.name', 'Yoo Chat') }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.js'])

        <script>
            const savedTheme = localStorage.getItem('yoo-chat-theme') || 'light';
            document.documentElement.classList.toggle('dark', savedTheme === 'dark');
            document.documentElement.dataset.theme = savedTheme;
        </script>
    </head>
    <body class="font-sans antialiased text-slate-900 dark:text-slate-100">
        <div class="min-h-screen bg-slate-100 dark:bg-slate-950">
            <div class="fixed right-4 top-4 z-20">
                <button
                    id="auth-theme-toggle"
                    type="button"
                    class="flex h-11 w-11 items-center justify-center rounded-full border border-slate-200 bg-white text-lg shadow-sm transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-violet-500 dark:border-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800"
                    aria-label="Toggle theme"
                >
                    <span id="auth-theme-icon">🌙</span>
                </button>
            </div>

            <div class="grid min-h-screen lg:grid-cols-[1.05fr_0.95fr]">
                <aside class="hidden flex-col justify-between bg-violet-700 p-12 text-white lg:flex">
                    <a href="{{ url('/') }}" class="flex items-center gap-3 text-xl font-bold">
                        <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-white text-lg text-violet-700 shadow-lg">Y</span>
                        <span>Yoo Chat</span>
                    </a>

                    <div class="flex max-w-lg flex-col gap-5">
                        <div class="flex h-16 w-16 items-center justify-center rounded-3xl bg-white/10 text-3xl">💬</div>
                        <h1 class="text-4xl font-bold leading-tight">Messages that feel close, even from far away.</h1>
                        <p class="text-lg text-violet-100">Connect with people, follow conversations in real time and stay in the moment.</p>
                    </div>

                    <p class="text-sm text-violet-200">Yoo Chat · Private real-time messaging</p>
                </aside>

                <main class="flex items-center justify-center p-5 sm:p-8">
                    <div class="w-full max-w-md">
                        <a href="{{ url('/') }}" class="mb-8 flex items-center gap-3 text-lg font-bold text-slate-900 dark:text-white lg:hidden">
                            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-violet-700 text-white">Y</span>
                            <span>Yoo Chat</span>
                        </a>

                        <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-xl shadow-slate-200/50 dark:border-slate-800 dark:bg-slate-900 dark:shadow-black/20 sm:p-8">
                            {{ $slot }}
                        </div>
                    </div>
                </main>
            </div>
        </div>

        <script>
            const themeToggle = document.getElementById('auth-theme-toggle');
            const themeIcon = document.getElementById('auth-theme-icon');

            function updateAuthThemeIcon() {
                themeIcon.textContent =
                    document.documentElement.classList.contains('dark') ? '☀️' : '🌙';
            }

            updateAuthThemeIcon();

            themeToggle.addEventListener('click', () => {
                const isDark = document.documentElement.classList.contains('dark');
                const nextTheme = isDark ? 'light' : 'dark';

                document.documentElement.classList.toggle('dark', !isDark);
                document.documentElement.dataset.theme = nextTheme;
                localStorage.setItem('yoo-chat-theme', nextTheme);
                updateAuthThemeIcon();
            });

            document.querySelectorAll('[data-password-toggle]').forEach((button) => {
                const inputId = button.dataset.passwordToggle;
                const input = document.getElementById(inputId);

                button.addEventListener('click', () => {
                    const showPassword = input.type === 'password';
                    input.type = showPassword ? 'text' : 'password';
                    button.textContent = showPassword ? 'Hide' : 'Show';
                    button.setAttribute('aria-label',
                        showPassword ? 'Hide password' : 'Show password');
                });
            });
        </script>
    </body>
</html>
