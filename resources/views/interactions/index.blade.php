<x-app-layout>
    <x-slot name="title">Interactions</x-slot>
    <x-slot name="header">
        <x-page-header eyebrow="Interactions" heading="Interaction log">
            <p class="mt-1 text-sm text-muted">Calls, emails, meetings and WhatsApp messages with every customer, newest first. Log a new one on the customer's page.</p>
        </x-page-header>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">

            <div class="flex flex-wrap gap-2 text-sm">
                <a href="{{ route('interactions.index') }}"
                   class="chip {{ empty($filters['follow_up']) ? 'chip-active' : '' }}">All</a>
                <a href="{{ route('interactions.index', ['follow_up' => 'due']) }}"
                   class="chip {{ ($filters['follow_up'] ?? null) === 'due' ? 'chip-active' : '' }}">
                    Follow-ups due <span class="ms-1 rounded-full bg-star px-1.5 text-xs text-white">{{ $dueCount }}</span>
                </a>
                <a href="{{ route('interactions.index', ['follow_up' => 'pending']) }}"
                   class="chip {{ ($filters['follow_up'] ?? null) === 'pending' ? 'chip-active' : '' }}">All open follow-ups</a>
            </div>

            {{-- Names above the boxes; choosing a type applies it at once (data-auto-submit, resources/js/app.js). --}}
            <form method="GET" action="{{ route('interactions.index') }}" data-auto-submit class="flex flex-wrap items-end gap-3">
                @if (! empty($filters['follow_up']))
                    <input type="hidden" name="follow_up" value="{{ $filters['follow_up'] }}">
                @endif
                <div class="flex-1 min-w-[14rem]">
                    <label for="customer" class="block text-sm font-medium text-muted">Customer name</label>
                    <input id="customer" name="customer" type="search" value="{{ $filters['customer'] ?? '' }}" placeholder="Type a name"
                           class="mt-1 w-full field">
                </div>
                <div>
                    <label for="type" class="block text-sm font-medium text-muted">Type</label>
                    <select id="type" name="type" class="mt-1 field">
                        <option value="">All types</option>
                        @foreach ($types as $type)
                            <option value="{{ $type->value }}" @selected(($filters['type'] ?? null) === $type->value)>{{ $type->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <x-primary-button>Search</x-primary-button>
            </form>

            <div class="card overflow-x-auto">
                <table class="table-stack min-w-full divide-y divide-line text-sm">
                    <thead class="table-head">
                        <tr>
                            <th scope="col" class="px-4 py-3">When</th>
                            <th scope="col" class="px-4 py-3">Customer</th>
                            <th scope="col" class="px-4 py-3">Type</th>
                            <th scope="col" class="px-4 py-3">Notes</th>
                            <th scope="col" class="px-4 py-3">Follow-up</th>
                            <th scope="col" class="px-4 py-3">By</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @forelse ($interactions as $interaction)
                            <tr class="align-top hover:bg-tint">
                                <td class="px-4 py-3 whitespace-nowrap text-muted" data-label="When">{{ $interaction->occurred_at->format('j M Y, g:i a') }}</td>
                                <td class="stack-title px-4 py-3 font-medium"><a href="{{ route('customers.show', $interaction->customer) }}" class="text-brand-text hover:underline">{{ $interaction->customer->name }}</a></td>
                                <td class="px-4 py-3" data-label="Type"><span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $interaction->type->badgeClasses() }}">{{ $interaction->type->label() }}</span></td>
                                <td class="px-4 py-3 max-w-md" data-label="Notes">{{ Str::limit($interaction->notes, 90) }}</td>
                                <td class="px-4 py-3 whitespace-nowrap {{ $interaction->follow_up_on ? '' : 'stack-hide' }}" data-label="Follow-up">@include('interactions._follow-up')</td>
                                <td class="px-4 py-3 whitespace-nowrap text-muted" data-label="By">{{ $interaction->user?->name ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-10 text-center text-muted">No interactions match these filters.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div>{{ $interactions->links() }}</div>
        </div>
    </div>
</x-app-layout>
