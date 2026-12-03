<x-app-layout>
    <x-slot name="header">
        <a href="{{ route('customers.show', $interaction->customer) }}" class="text-sm text-muted hover:underline">← {{ $interaction->customer->name }}</a>
        <h2 class="text-2xl font-extrabold tracking-tight text-ink">Edit interaction</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-4">
            <form method="POST" action="{{ route('interactions.update', $interaction) }}" class="card p-6 space-y-6">
                @csrf
                @method('PUT')
                @include('interactions._form')
                <div class="flex items-center gap-4">
                    <x-primary-button>Save changes</x-primary-button>
                    <a href="{{ route('customers.show', $interaction->customer) }}" class="text-sm text-muted underline">Cancel</a>
                </div>
            </form>

            @can('delete', $interaction)
            <form method="POST" action="{{ route('interactions.destroy', $interaction) }}" class="px-4 sm:px-0"
                  onsubmit="return confirm('Delete this interaction?');">
                @csrf
                @method('DELETE')
                <button class="text-sm text-bad hover:underline">Delete this interaction</button>
            </form>
            @endcan
        </div>
    </div>
</x-app-layout>
