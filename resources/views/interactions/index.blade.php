<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Interactions</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">

            <div class="flex flex-wrap gap-2 px-4 sm:px-0 text-sm">
                <a href="{{ route('interactions.index') }}"
                   class="rounded-full px-3 py-1 {{ empty($filters['follow_up']) ? 'bg-gray-800 text-white' : 'bg-white text-gray-700 border border-gray-300' }}">All</a>
                <a href="{{ route('interactions.index', ['follow_up' => 'due']) }}"
                   class="rounded-full px-3 py-1 {{ ($filters['follow_up'] ?? null) === 'due' ? 'bg-gray-800 text-white' : 'bg-white text-gray-700 border border-gray-300' }}">
                    Follow-ups due <span class="ms-1 rounded-full bg-red-600 px-1.5 text-xs text-white">{{ $dueCount }}</span>
                </a>
                <a href="{{ route('interactions.index', ['follow_up' => 'pending']) }}"
                   class="rounded-full px-3 py-1 {{ ($filters['follow_up'] ?? null) === 'pending' ? 'bg-gray-800 text-white' : 'bg-white text-gray-700 border border-gray-300' }}">All open follow-ups</a>
            </div>

            <form method="GET" action="{{ route('interactions.index') }}" class="flex flex-wrap gap-2 px-4 sm:px-0">
                @if (! empty($filters['follow_up']))
                    <input type="hidden" name="follow_up" value="{{ $filters['follow_up'] }}">
                @endif
                <label for="customer" class="sr-only">Customer name</label>
                <input id="customer" name="customer" type="search" value="{{ $filters['customer'] ?? '' }}" placeholder="Customer name"
                       class="flex-1 min-w-[14rem] rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                <label for="type" class="sr-only">Type</label>
                <select id="type" name="type" class="rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">All types</option>
                    @foreach ($types as $type)
                        <option value="{{ $type->value }}" @selected(($filters['type'] ?? null) === $type->value)>{{ $type->label() }}</option>
                    @endforeach
                </select>
                <x-primary-button>Filter</x-primary-button>
            </form>

            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                        <tr>
                            <th scope="col" class="px-4 py-3">When</th>
                            <th scope="col" class="px-4 py-3">Customer</th>
                            <th scope="col" class="px-4 py-3">Type</th>
                            <th scope="col" class="px-4 py-3">Notes</th>
                            <th scope="col" class="px-4 py-3">Follow-up</th>
                            <th scope="col" class="px-4 py-3">By</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($interactions as $interaction)
                            <tr class="align-top hover:bg-gray-50">
                                <td class="px-4 py-3 whitespace-nowrap text-gray-600">{{ $interaction->occurred_at->format('j M Y, g:i a') }}</td>
                                <td class="px-4 py-3 font-medium"><a href="{{ route('customers.show', $interaction->customer) }}" class="text-indigo-700 hover:underline">{{ $interaction->customer->name }}</a></td>
                                <td class="px-4 py-3"><span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $interaction->type->badgeClasses() }}">{{ $interaction->type->label() }}</span></td>
                                <td class="px-4 py-3 max-w-md">{{ Str::limit($interaction->notes, 90) }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">@include('interactions._follow-up')</td>
                                <td class="px-4 py-3 whitespace-nowrap text-gray-600">{{ $interaction->user?->name ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-10 text-center text-gray-500">No interactions match these filters.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="px-4 sm:px-0">{{ $interactions->links() }}</div>
        </div>
    </div>
</x-app-layout>
