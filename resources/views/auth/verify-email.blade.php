<x-guest-layout>
    <x-slot name="heading">Check your email</x-slot>
    <x-slot name="intro">We sent you a link to verify your address. Click it to continue.</x-slot>

    @if (session('status') == 'verification-link-sent')
        <x-auth-session-status class="mb-5" :status="__('A new verification link has been sent to the email address you provided during registration.')" />
    @endif

    <p class="text-sm text-muted">{{ __('If you didn\'t receive the email, we will gladly send you another.') }}</p>

    <div class="mt-6 flex flex-wrap items-center justify-between gap-4">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <x-primary-button>{{ __('Resend Verification Email') }}</x-primary-button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="link text-sm">{{ __('Log Out') }}</button>
        </form>
    </div>
</x-guest-layout>
