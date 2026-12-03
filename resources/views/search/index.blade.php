<x-app-layout>
    <x-slot name="title">{{ $term === '' ? 'Search' : "Search: {$term}" }}</x-slot>
    <x-slot name="header">
        <p class="eyebrow">Search</p>
        <h1 class="mt-1.5 text-2xl font-bold tracking-tight text-ink">
            @if ($term === '')
                Search customers and tickets
            @else
                Results for “{{ $term }}”
            @endif
        </h1>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            @if ($term === '')
                <p class="max-w-2xl text-muted">
                    Type in the search box at the top: a customer's name, email or phone number, a ticket title,
                    or a ticket number like #12{{ $searchIdNumbers ? ', or a full ID number' : '' }}. Press <kbd class="rounded border border-line-strong bg-surface px-1.5 text-xs">/</kbd> on any page to jump there.
                </p>
            @else
                <div class="grid gap-6 lg:grid-cols-2">
                    <section class="card" aria-labelledby="customer-results">
                        <div class="flex items-baseline justify-between gap-4 border-b border-line px-5 py-4">
                            <h2 id="customer-results" class="font-semibold text-ink">Customers <span class="font-normal text-muted">{{ $customerCount }}</span></h2>
                            @if ($customerCount > $customers->count())
                                <a href="{{ route('customers.index', ['q' => $term]) }}" class="link text-sm">All {{ $customerCount }} →</a>
                            @endif
                        </div>
                        <ul class="divide-y divide-line">
                            @forelse ($customers as $customer)
                                <li>
                                    <a href="{{ route('customers.show', $customer) }}" class="block px-5 py-3 transition hover:bg-tint/60 focus:outline-none focus-visible:bg-tint">
                                        <span class="block truncate font-medium text-brand-text">{{ $customer->name }}</span>
                                        <span class="block truncate text-sm text-muted">{{ $customer->phone }}{{ $customer->email ? ' · '.$customer->email : '' }}</span>
                                    </a>
                                </li>
                            @empty
                                <li class="px-5 py-8 text-center text-sm text-muted">No customers match.</li>
                            @endforelse
                        </ul>
                    </section>

                    <section class="card" aria-labelledby="ticket-results">
                        <div class="flex items-baseline justify-between gap-4 border-b border-line px-5 py-4">
                            <h2 id="ticket-results" class="font-semibold text-ink">Tickets <span class="font-normal text-muted">{{ $ticketCount }}</span></h2>
                            @if ($ticketCount > $tickets->count())
                                <a href="{{ route('tickets.index', ['q' => $term, 'status' => 'all']) }}" class="link text-sm">All {{ $ticketCount }} →</a>
                            @endif
                        </div>
                        <ul class="divide-y divide-line">
                            @forelse ($tickets as $ticket)
                                <li>
                                    <a href="{{ route('tickets.show', $ticket) }}" class="block px-5 py-3 transition hover:bg-tint/60 focus:outline-none focus-visible:bg-tint">
                                        <span class="block truncate font-medium text-brand-text">#{{ $ticket->id }} {{ $ticket->title }}</span>
                                        <span class="mt-1 flex flex-wrap items-center gap-2 text-sm">
                                            @include('tickets._badges')
                                            <span class="text-muted">{{ $ticket->customer->name }}</span>
                                        </span>
                                    </a>
                                </li>
                            @empty
                                <li class="px-5 py-8 text-center text-sm text-muted">No tickets match.</li>
                            @endforelse
                        </ul>
                    </section>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
