<x-guest-layout>
    <x-slot name="heading">Reset your password</x-slot>
    <x-slot name="intro">Enter your email and we'll send you a link to choose a new password.</x-slot>

    <x-auth-session-status class="mb-5" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="grid gap-5">
        @csrf

        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="block mt-1.5 w-full" type="email" name="email" :value="old('email')" required autofocus />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <x-primary-button class="w-full py-2.5">{{ __('Email Password Reset Link') }}</x-primary-button>
    </form>

    <p class="mt-6 border-t border-line pt-5 text-center text-sm text-muted">
        Remembered it? <a class="link" href="{{ route('login') }}">Back to sign in</a>
    </p>
</x-guest-layout>
