<x-app-layout>
    <x-slot name="title">Edit interaction</x-slot>
    <x-slot name="header">
        <x-page-header :crumbs="[['Customers', route('customers.index')], [$interaction->customer->name, route('customers.show', $interaction->customer)]]"
                       :back="route('customers.show', $interaction->customer)" heading="Edit interaction" />
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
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
            <form method="POST" action="{{ route('interactions.destroy', $interaction) }}" 
                  data-confirm="Delete this interaction with {{ $interaction->customer->name }}? This can't be undone." data-confirm-button="Delete interaction">
                @csrf
                @method('DELETE')
                <button class="inline-flex items-center gap-1.5 text-sm font-medium text-bad hover:underline"><x-icon name="trash" class="h-4 w-4" />Delete this interaction</button>
            </form>
            @endcan
        </div>
    </div>
</x-app-layout>
