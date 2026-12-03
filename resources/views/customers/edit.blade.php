<x-app-layout>
    <x-slot name="header">
        <h2 class="text-2xl font-extrabold tracking-tight text-ink">Edit {{ $customer->name }}</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            <form method="POST" action="{{ route('customers.update', $customer) }}" class="card p-6 space-y-6">
                @csrf
                @method('PUT') {{-- HTML forms only send GET/POST; this hidden field tells Laravel it's a PUT --}}
                @include('customers._form')
                <div class="flex items-center gap-4">
                    <x-primary-button>Save changes</x-primary-button>
                    <a href="{{ route('customers.show', $customer) }}" class="text-sm text-muted underline">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
