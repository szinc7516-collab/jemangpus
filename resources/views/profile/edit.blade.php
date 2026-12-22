<x-app-layout>
    <div class="min-h-screen bg-[#faf9f6] py-8 sm:py-10">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            <h1 class="text-2xl font-bold tracking-tight text-[#8b0000] mb-6">{{ __('My Account') }}</h1>

            <div class="space-y-6">
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-4">
                    @include('profile.partials.update-profile-information-form')
                </div>

                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-4">
                    @include('profile.partials.update-password-form')
                </div>

                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-4">
                    @include('profile.partials.delete-user-form')
                </div>
            </div>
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
</x-app-layout>
