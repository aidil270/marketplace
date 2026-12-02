<x-guest-layout>
    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <!-- Email Address -->
        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div class="mt-4">
            <x-input-label for="password" :value="__('Password')" />

            <x-text-input id="password" class="block mt-1 w-full"
                            type="password"
                            name="password"
                            required autocomplete="current-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Remember Me -->
        <div class="block mt-4">
            <label for="remember_me" class="inline-flex items-center cursor-pointer">
                <input id="remember_me" type="checkbox" class="rounded border-slate-300 text-primary shadow-xs focus:ring-secondary focus:ring-opacity-20" name="remember">
                <span class="ms-2 text-xs font-medium text-slate-600">{{ __('Ingat saya') }}</span>
            </label>
        </div>

        <div class="flex items-center justify-between mt-6">
            @if (Route::has('password.request'))
                <a class="text-xs font-semibold text-secondary hover:text-primary transition rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-secondary" href="{{ route('password.request') }}">
                    {{ __('Lupa kata sandi?') }}
                </a>
            @endif

            <x-primary-button class="ms-auto">
                {{ __('Masuk') }}
            </x-primary-button>
        </div>

        <div class="mt-6 pt-5 border-t border-slate-100 text-center">
            <p class="text-sm text-slate-600">
                Belum punya akun?
                <a
                    href="{{ route('register') }}"
                    class="inline-flex items-center py-2 px-1 font-semibold text-primary hover:text-secondary transition rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-secondary"
                >
                    Daftar sekarang
                </a>
            </p>
        </div>
    </form>
</x-guest-layout>
