<x-app-layout>
    <x-slot name="header">
        <a href="{{ route('tickets.show', $ticket) }}" class="text-sm text-muted hover:underline">← Ticket #{{ $ticket->id }}</a>
        <h2 class="text-2xl font-extrabold tracking-tight text-ink">Edit ticket</h2>
    </x-slot>
    <div class="py-8">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-4">
            <form method="POST" action="{{ route('tickets.update', $ticket) }}" class="card p-6 space-y-6">
                @csrf
                @method('PUT')
                @include('tickets._form')
                <div class="flex items-center gap-4">
                    <x-primary-button>Save changes</x-primary-button>
                    <a href="{{ route('tickets.show', $ticket) }}" class="text-sm text-muted underline">Cancel</a>
                </div>
            </form>
            @can('delete', $ticket)
            <form method="POST" action="{{ route('tickets.destroy', $ticket) }}" class="px-4 sm:px-0" onsubmit="return confirm('Delete ticket #{{ $ticket->id }}?');">
                @csrf
                @method('DELETE')
                <button class="text-sm text-bad hover:underline">Delete this ticket</button>
            </form>
            @endcan
        </div>
    </div>
</x-app-layout>
