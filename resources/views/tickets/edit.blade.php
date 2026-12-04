<x-app-layout>
    <x-slot name="title">Edit ticket #{{ $ticket->id }}</x-slot>
    <x-slot name="header">
        <x-page-header :back="route('tickets.show', $ticket)" heading="Edit ticket">
            <p class="mt-1 text-muted">#{{ $ticket->id }} {{ $ticket->title }}</p>
        </x-page-header>
    </x-slot>
    <div class="py-8">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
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
            <form method="POST" action="{{ route('tickets.destroy', $ticket) }}" data-confirm="Delete ticket #{{ $ticket->id }}, {{ $ticket->title }}? This can't be undone." data-confirm-button="Delete ticket">
                @csrf
                @method('DELETE')
                <button class="inline-flex items-center gap-1.5 text-sm font-medium text-bad hover:underline"><x-icon name="trash" class="h-4 w-4" />Delete this ticket</button>
            </form>
            @endcan
        </div>
    </div>
</x-app-layout>
