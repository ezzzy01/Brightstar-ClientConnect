<x-app-layout>
    <x-slot name="title">Edit {{ $customer->name }}</x-slot>
    <x-slot name="header">
        <x-page-header :back="route('customers.show', $customer)" heading="Edit customer">
            <p class="mt-1 text-muted">{{ $customer->name }}</p>
        </x-page-header>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            <form method="POST" action="{{ route('customers.update', $customer) }}" class="card p-6 space-y-6">
                @csrf
                @method('PUT') {{-- HTML forms only send GET/POST; this hidden field tells Laravel it's a PUT --}}
                @include('customers._form')
                <div class="flex items-center gap-4">
                    <x-primary-button>Save changes</x-primary-button>
                    <a href="{{ route('customers.show', $customer) }}" class="text-sm text-muted underline">Cancel</a>
                </div>
            </form>

            {{-- Deleting lives here, at the bottom of the edit page (as for tickets and interactions), not next to
                 Edit on the customer page where it's easy to hit by mistake. Admins only (CustomerPolicy). --}}
            @can('delete', $customer)
                @php
                    // Deleting a customer deletes their interactions and tickets too (cascade in the database), so say so.
                    $alsoDeleted = collect([
                        $customer->interactions_count ? $customer->interactions_count.' '.Str::plural('interaction', $customer->interactions_count) : null,
                        $customer->tickets_count ? $customer->tickets_count.' '.Str::plural('ticket', $customer->tickets_count) : null,
                    ])->filter()->join(' and ');
                @endphp
                <form method="POST" action="{{ route('customers.destroy', $customer) }}" data-confirm-button="Delete customer"
                      data-confirm="Delete {{ $customer->name }}?{{ $alsoDeleted ? " Their {$alsoDeleted} will be deleted too." : '' }} This can't be undone.">
                    @csrf
                    @method('DELETE')
                    <button class="inline-flex items-center gap-1.5 text-sm font-medium text-bad hover:underline"><x-icon name="trash" class="h-4 w-4" />Delete this customer</button>
                </form>
            @endcan
        </div>
    </div>
</x-app-layout>
