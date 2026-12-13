<x-guest-layout>
    <form method="POST" action="{{ route('register') }}">
        @csrf

        <!-- Name -->
        <div>
            <x-input-label for="name" :value="__('Name')" />
            <x-text-input id="name" class="block mt-1 w-full" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <!-- NIM -->
        <div class="mt-4">
            <x-input-label for="nim_nip" value="NIM" />
            <x-text-input id="nim_nip" class="block mt-1 w-full" type="text" name="nim_nip" :value="old('nim_nip')" required placeholder="Contoh: 1252001001" />
            <x-input-error :messages="$errors->get('nim_nip')" class="mt-2" />
        </div>

        <!-- Program Studi / Organisasi / Unit -->
        <div class="mt-4">
            <x-input-label for="organisasi_unit" value="Program Studi / Organisasi / Unit" />
            <x-text-input id="organisasi_unit" class="block mt-1 w-full" type="text" name="organisasi_unit" :value="old('organisasi_unit')" required placeholder="Contoh: Informatika / HMTIF" />
            <x-input-error :messages="$errors->get('organisasi_unit')" class="mt-2" />
        </div>

        <!-- Nomor HP / WhatsApp -->
        <div class="mt-4">
            <x-input-label for="no_hp" value="Nomor HP / WhatsApp" />
            <x-text-input id="no_hp" class="block mt-1 w-full" type="text" name="no_hp" :value="old('no_hp')" required placeholder="Contoh: 081234567890" autocomplete="tel" />
            <x-input-error :messages="$errors->get('no_hp')" class="mt-2" />
        </div>

        <!-- Email Address -->
        <div class="mt-4">
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autocomplete="username" placeholder="nama@student.bakrie.ac.id" />
            <p class="mt-1 text-xs text-gray-500">Wajib menggunakan email mahasiswa Universitas Bakrie (@student.bakrie.ac.id).</p>
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div class="mt-4">
            <x-input-label for="password" :value="__('Password')" />

            <x-text-input id="password" class="block mt-1 w-full"
                            type="password"
                            name="password"
                            required autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Confirm Password -->
        <div class="mt-4">
            <x-input-label for="password_confirmation" :value="__('Confirm Password')" />

            <x-text-input id="password_confirmation" class="block mt-1 w-full"
                            type="password"
                            name="password_confirmation" required autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="flex items-center justify-end mt-4">
            <a class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500" href="{{ route('login') }}">
                {{ __('Already registered?') }}
            </a>

            <x-primary-button class="ms-4">
                {{ __('Register') }}
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
