<x-guest-layout :bare="true">
    <div class="min-h-screen flex items-center justify-center bg-[#faf9f6] px-4 py-10">
        <div class="w-full max-w-md bg-white rounded-2xl border border-slate-200 shadow-sm p-8">
            <div class="flex flex-col items-center text-center">
                <a href="/" class="inline-flex items-center justify-center" aria-label="{{ config('app.name', 'JEMANGPUS') }}">
                    <x-application-logo class="w-24 h-24 fill-current text-[#8b0000]" />
                </a>
                <h1 class="mt-1 text-3xl font-bold tracking-tight text-[#8b0000]">Login here</h1>
            </div>

            <!-- Session Status -->
            <x-auth-session-status class="mt-4" :status="session('status')" />

            <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-4">
                @csrf

                <!-- Email Address -->
                <div>
                    <label for="email" class="sr-only">{{ __('Email') }}</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-500">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" />
                            </svg>
                        </span>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" placeholder="Email"
                            class="block w-full rounded-lg border border-slate-300 bg-white py-2.5 pl-10 pr-3 text-sm text-slate-900 placeholder:text-slate-400 shadow-sm transition focus:border-red-900 focus:outline-none focus:ring-1 focus:ring-red-900" />
                    </div>
                    <x-input-error :messages="$errors->get('email')" class="mt-2" />
                </div>

                <!-- Password -->
                <div>
                    <label for="password" class="sr-only">{{ __('Password') }}</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-500">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                            </svg>
                        </span>
                        <input id="password" name="password" type="password" required autocomplete="current-password" placeholder="Password"
                            class="block w-full rounded-lg border border-slate-300 bg-white py-2.5 pl-10 pr-11 text-sm text-slate-900 placeholder:text-slate-400 shadow-sm transition focus:border-red-900 focus:outline-none focus:ring-1 focus:ring-red-900" />
                        <button type="button" data-password-toggle="password" aria-label="Show password" aria-pressed="false"
                            class="absolute inset-y-0 right-0 flex items-center pr-3 text-slate-500 transition hover:text-[#8b0000] focus:outline-none focus-visible:text-[#8b0000]">
                            <svg data-eye-open class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                            </svg>
                            <svg data-eye-off class="hidden h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                            </svg>
                        </button>
                    </div>
                    <x-input-error :messages="$errors->get('password')" class="mt-2" />
                </div>

                <!-- Remember Me & Forgot Password -->
                <div class="flex items-center justify-between gap-3 pt-1">
                    <label for="remember_me" class="inline-flex items-center gap-2 text-sm text-slate-600">
                        <input id="remember_me" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-red-900 shadow-sm focus:ring-red-900" name="remember">
                        <span>{{ __('Remember me') }}</span>
                    </label>

                    @if (Route::has('password.request'))
                        <a class="text-sm font-medium text-[#8b0000] hover:text-red-950 rounded-md focus:outline-none focus:ring-2 focus:ring-red-900 focus:ring-offset-2" href="{{ route('password.request') }}">
                            {{ __('Forgot your password?') }}
                        </a>
                    @endif
                </div>

                <!-- Sign In -->
                <button type="submit" class="flex w-full items-center justify-center rounded-lg bg-[#8b0000] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-red-950 focus:outline-none focus:ring-2 focus:ring-red-900 focus:ring-offset-2">
                    {{ __('Sign In') }}
                </button>

                @if (Route::has('register'))
                    <div class="pt-1 text-center">
                        <a class="text-sm font-medium text-[#8b0000] hover:text-red-950 rounded-md focus:outline-none focus:ring-2 focus:ring-red-900 focus:ring-offset-2" href="{{ route('register') }}">
                            {{ __('Create new account') }}
                        </a>
                    </div>
                @endif
            </form>
        </div>
    </div>

    <script>
        (function () {
            document.querySelectorAll('[data-password-toggle]').forEach(function (button) {
                var input = document.getElementById(button.getAttribute('data-password-toggle'));
                if (!input) return;

                var eyeOpen = button.querySelector('[data-eye-open]');
                var eyeOff = button.querySelector('[data-eye-off]');

                button.addEventListener('click', function () {
                    var showPassword = input.type === 'password';
                    input.type = showPassword ? 'text' : 'password';
                    button.setAttribute('aria-label', showPassword ? 'Hide password' : 'Show password');
                    button.setAttribute('aria-pressed', showPassword ? 'true' : 'false');
                    if (eyeOpen) eyeOpen.classList.toggle('hidden', showPassword);
                    if (eyeOff) eyeOff.classList.toggle('hidden', !showPassword);
                });
            });
        })();
    </script>
</x-guest-layout>
