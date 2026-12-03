<x-app-layout>
    <x-slot name="title">Add customer</x-slot>
    <x-slot name="header">
        <x-page-header :crumbs="[['Customers', route('customers.index')]]" heading="Add customer" />
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            <form method="POST" action="{{ route('customers.store') }}" class="card p-6 space-y-6">
                @csrf {{-- hidden token that proves the form came from this site (CSRF protection) --}}
                @include('customers._form')
                <div class="flex items-center gap-4">
                    <x-primary-button>Save customer</x-primary-button>
                    <a href="{{ route('customers.index') }}" class="text-sm text-muted underline">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
