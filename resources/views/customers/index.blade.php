<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Customers</h2>
            <a href="{{ route('customers.create') }}"
               class="inline-flex items-center px-4 py-2 bg-gray-800 rounded-md text-xs font-semibold text-white uppercase tracking-widest hover:bg-gray-700">
                + Add customer
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">

            {{-- Search: a normal GET form, so the search is in the URL (?q=ali) and can be bookmarked --}}
            <form method="GET" action="{{ route('customers.index') }}" class="flex flex-wrap gap-2 px-4 sm:px-0">
                <label for="q" class="sr-only">Search customers</label>
                <input id="q" name="q" type="search" value="{{ $search }}" placeholder="Search name, email, phone or ID number"
                       class="flex-1 min-w-[16rem] rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                <label for="sort" class="sr-only">Sort</label>
                <select id="sort" name="sort" class="rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="name" @selected($sort === 'name')>Name A–Z</option>
                    <option value="newest" @selected($sort === 'newest')>Newest first</option>
                </select>
                <x-primary-button>Search</x-primary-button>
                @if ($search !== '')
                    <a href="{{ route('customers.index') }}" class="self-center text-sm text-gray-600 underline">Clear</a>
                @endif
            </form>

            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                        <tr>
                            <th scope="col" class="px-4 py-3">Name</th>
                            <th scope="col" class="px-4 py-3">Phone</th>
                            <th scope="col" class="px-4 py-3">Email</th>
                            <th scope="col" class="px-4 py-3">ID number</th>
                            <th scope="col" class="px-4 py-3">Last contact</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($customers as $customer)
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-3 font-medium">
                                    <a href="{{ route('customers.show', $customer) }}" class="text-indigo-700 hover:underline">{{ $customer->name }}</a>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">{{ $customer->phone }}</td>
                                <td class="px-4 py-3">{{ $customer->email ?? '—' }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">{{ $customer->id_number ?? '—' }}</td>
                                <td class="px-4 py-3 whitespace-nowrap text-gray-500">
                                    {{ $customer->interactions_max_occurred_at ? \Illuminate\Support\Carbon::parse($customer->interactions_max_occurred_at)->diffForHumans() : 'Never' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-10 text-center text-gray-500">
                                    @if ($search !== '')
                                        No customers match “{{ $search }}”.
                                    @else
                                        No customers yet. <a href="{{ route('customers.create') }}" class="text-indigo-700 underline">Add the first one</a>.
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="px-4 sm:px-0">
                {{ $customers->links() }}
            </div>
        </div>
    </div>
</x-app-layout>
