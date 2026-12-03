<x-guest-layout>
    <x-slot name="heading">Waiting for approval</x-slot>
    <x-slot name="intro">Thanks for signing up and verifying your email, {{ auth()->user()->name }}.</x-slot>

    <div class="flex gap-4">
        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-warn-soft text-warn" aria-hidden="true">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2" stroke-linecap="round"/></svg>
        </span>
        <div class="space-y-2 text-sm text-muted">
            <p>An admin needs to approve your account before you can see customer data.</p>
            <p>You'll get an email at <strong class="text-ink">{{ auth()->user()->email }}</strong> as soon as it's approved.</p>
        </div>
    </div>

    <form method="POST" action="{{ route('logout') }}" class="mt-6 border-t border-line pt-5">
        @csrf
        <x-secondary-button type="submit">Log out</x-secondary-button>
    </form>
</x-guest-layout>
