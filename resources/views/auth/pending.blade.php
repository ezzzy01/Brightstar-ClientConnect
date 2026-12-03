<x-guest-layout>
    <div class="space-y-4 text-sm text-gray-700">
        <h1 class="text-lg font-semibold text-gray-900">Waiting for approval</h1>
        <p>Thanks for signing up and verifying your email, {{ auth()->user()->name }}. An admin needs to approve your account before you can see customer data.</p>
        <p>You'll get an email at <strong>{{ auth()->user()->email }}</strong> as soon as it's approved.</p>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <x-secondary-button type="submit">Log out</x-secondary-button>
        </form>
    </div>
</x-guest-layout>
