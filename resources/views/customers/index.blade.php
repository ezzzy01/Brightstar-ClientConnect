<x-app-layout>
    <x-slot name="title">Customers</x-slot>
    <x-slot name="header">
        <x-page-header eyebrow="Customers" heading="All customers">
            <p class="mt-1 text-sm text-muted">Open a customer to see every call, email, meeting and ticket with them.</p>
            @can('create', App\Models\Customer::class)
                <x-slot name="actions">
                    <a href="{{ route('customers.create') }}" class="btn btn-primary"><x-icon name="plus" class="h-4 w-4" />Add customer</a>
                </x-slot>
            @endcan
        </x-page-header>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">

            {{-- Search: a normal GET form, so the search is in the URL (?q=ali) and can be bookmarked --}}
            <form method="GET" action="{{ route('customers.index') }}" data-auto-submit class="flex flex-wrap items-end gap-3">
                <div class="flex-1 min-w-[16rem]">
                    <label for="q" class="block text-sm font-medium text-muted">Search customers</label>
                    <input id="q" name="q" type="search" value="{{ $search }}" placeholder="{{ $searchIdNumbers ? 'Search name, email, phone or full ID number' : 'Search name, email or phone' }}"
                           class="mt-1 w-full field">
                </div>
                <div>
                    <label for="sort" class="block text-sm font-medium text-muted">Order</label>
                    <select id="sort" name="sort" class="mt-1 field">
                        <option value="name" @selected($sort === 'name')>Name A–Z</option>
                        <option value="newest" @selected($sort === 'newest')>Newest first</option>
                    </select>
                </div>
                <x-primary-button>Search</x-primary-button>
                @if ($search !== '')
                    <a href="{{ route('customers.index') }}" class="btn btn-secondary">Clear search</a>
                @endif
            </form>

            <div class="card overflow-x-auto">
                <table class="table-stack min-w-full divide-y divide-line text-sm">
                    <thead class="table-head">
                        <tr>
                            <th scope="col" class="px-4 py-3">Name</th>
                            <th scope="col" class="px-4 py-3">Phone</th>
                            <th scope="col" class="px-4 py-3">Email</th>
                            <th scope="col" class="px-4 py-3">ID number</th>
                            <th scope="col" class="px-4 py-3">Last contact</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @forelse ($customers as $customer)
                            <tr class="hover:bg-tint">
                                <td class="stack-title px-4 py-3 font-medium">
                                    <a href="{{ route('customers.show', $customer) }}" class="text-brand-text hover:underline">{{ $customer->name }}</a>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap" data-label="Phone">{{ $customer->phone }}</td>
                                <td class="px-4 py-3" data-label="Email">{{ $customer->email ?? '—' }}</td>
                                <td class="px-4 py-3 whitespace-nowrap" data-label="ID number"><x-id-number :customer="$customer" /></td>
                                <td class="px-4 py-3 whitespace-nowrap text-muted" data-label="Last contact">
                                    {{ $customer->interactions_max_occurred_at ? \Illuminate\Support\Carbon::parse($customer->interactions_max_occurred_at)->diffForHumans() : 'Never' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-10 text-center text-muted">
                                    @if ($search !== '')
                                        No customers match “{{ $search }}”.
                                    @else
                                        No customers yet. <a href="{{ route('customers.create') }}" class="text-brand-text underline">Add the first one</a>.
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div>
                {{ $customers->links() }}
            </div>
        </div>
    </div>
</x-app-layout>
