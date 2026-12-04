<x-guest-layout>
    <x-slot name="heading">Sign in</x-slot>
    <x-slot name="intro">Welcome back. Sign in with your work email.</x-slot>

    <x-auth-session-status class="mb-5" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="grid gap-5">
        @csrf

        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="block mt-1.5 w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div>
            <div class="flex items-center justify-between">
                <x-input-label for="password" :value="__('Password')" />
                @if (Route::has('password.request'))
                    <a class="link text-sm" href="{{ route('password.request') }}">{{ __('Forgot your password?') }}</a>
                @endif
            </div>
            <x-text-input id="password" class="block mt-1.5 w-full" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <label for="remember_me" class="inline-flex items-center justify-self-start">
            <input id="remember_me" type="checkbox" class="rounded border-line-strong bg-surface text-brand shadow-sm focus:ring-brand" name="remember">
            <span class="ms-2 text-sm text-muted">{{ __('Keep me signed in on this computer') }}</span>
        </label>

        <x-primary-button class="w-full py-2.5">{{ __('Sign in') }}</x-primary-button>
    </form>

    <p class="mt-6 border-t border-line pt-5 text-center text-sm text-muted">
        New to the team? <a class="link" href="{{ route('register') }}">Create an account</a>
    </p>
</x-guest-layout>
