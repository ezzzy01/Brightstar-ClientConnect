<x-app-layout>
    <x-slot name="header">
        <h2 class="text-2xl font-extrabold tracking-tight text-ink">New ticket</h2>
    </x-slot>
    <div class="py-8">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            <form method="POST" action="{{ route('tickets.store') }}" class="card p-6 space-y-6">
                @csrf
                @include('tickets._form')
                <div class="flex items-center gap-4">
                    <x-primary-button>Create ticket</x-primary-button>
                    <a href="{{ url()->previous() }}" class="text-sm text-muted underline">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
