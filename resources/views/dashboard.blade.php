<x-app-layout>
    <x-slot name="title">Dashboard</x-slot>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="eyebrow">Dashboard</p>
                <h1 class="mt-1.5 text-2xl font-bold tracking-tight text-ink sm:text-3xl">Good {{ now()->hour < 12 ? 'morning' : (now()->hour < 18 ? 'afternoon' : 'evening') }}, {{ Str::before(auth()->user()->name, ' ') }}</h1>
                <p class="mt-1 text-sm text-muted"><time datetime="{{ now()->toDateString() }}">{{ now()->format('l, j F Y') }}</time></p>
            </div>
            <div class="flex flex-wrap gap-2">
                @can('create', App\Models\Customer::class)
                    <a href="{{ route('customers.create') }}" class="btn btn-secondary"><x-icon name="plus" class="h-4 w-4" />Add customer</a>
                @endcan
                @can('create', App\Models\Ticket::class)
                    <a href="{{ route('tickets.create') }}" class="btn btn-primary"><x-icon name="plus" class="h-4 w-4" />New ticket</a>
                @endcan
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            @can('viewAny', App\Models\User::class)
                @php($waiting = App\Models\User::pending()->count())
                @if ($waiting)
                    <a href="{{ route('admin.users.index') }}" class="flex items-center gap-2 rounded-lg border border-warn/30 bg-warn-soft px-4 py-3 text-sm font-medium text-warn hover:bg-warn-soft/70">
                        {{ $waiting }} new {{ Str::plural('user', $waiting) }} waiting for approval →
                    </a>
                @endif
            @endcan

            {{-- Headline numbers: stat tiles, not charts --}}
            <section aria-label="Totals" class="grid grid-cols-2 gap-4 lg:grid-cols-4">
                @php($tiles = [
                    // [label, number, note, link, does the note need attention?]
                    ['Customers', $stats['customers'], "+{$stats['newCustomers']} this month", route('customers.index'), false],
                    ['Active tickets', $stats['activeTickets'], "{$stats['openTickets']} open · {$stats['inProgressTickets']} in progress", route('tickets.index'), false],
                    ['Pending follow-ups', $stats['pendingFollowUps'], "{$stats['overdue']} overdue · {$stats['dueToday']} due today", route('interactions.index', ['follow_up' => 'pending']), $stats['overdue'] > 0],
                    ['Interactions this week', $stats['interactionsThisWeek'], "{$stats['interactionsLastWeek']} last week", route('interactions.index'), false],
                ])
                @foreach ($tiles as [$label, $value, $note, $href, $attention])
                    <a href="{{ $href }}" class="card group p-5 transition hover:border-brand/50 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand">
                        <div class="eyebrow">{{ $label }}</div>
                        <div class="mt-3 text-4xl font-bold tracking-tight text-ink tabular-nums">{{ $value }}</div>
                        <div class="mt-1 text-sm {{ $attention ? 'font-medium text-bad' : 'text-muted' }}">{{ $note }}</div>
                    </a>
                @endforeach
            </section>

            {{-- Charts: filled in by resources/js/dashboard.js after the page loads --}}
            <section data-dashboard-charts data-url="{{ route('dashboard.charts') }}" class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <p data-chart-status class="lg:col-span-3 text-sm text-muted" role="status">Loading charts…</p>

                <figure class="lg:col-span-2 card p-6">
                    <figcaption class="font-semibold text-ink">Interactions per week <span class="font-normal text-muted">· last 12 weeks</span></figcaption>
                    <div class="mt-4 h-64"><canvas id="chart-interactions" role="img" aria-label="Stacked bar chart of interactions per week by type. The same numbers are in the table below."></canvas></div>
                    <details class="mt-3 text-sm text-muted">
                        <summary class="cursor-pointer">View as table</summary>
                        <table id="table-interactions" class="mt-2 text-xs"></table>
                    </details>
                </figure>

                <figure class="card p-6">
                    <figcaption class="font-semibold text-ink">Active tickets by status <span class="font-normal text-muted">· by priority</span></figcaption>
                    <div class="mt-4 h-64"><canvas id="chart-statuses" role="img" aria-label="Stacked bar chart of open and in-progress tickets, split by priority. The same numbers are in the table below."></canvas></div>
                    <details class="mt-3 text-sm text-muted">
                        <summary class="cursor-pointer">View as table</summary>
                        <table id="table-statuses" class="mt-2 text-xs"></table>
                    </details>
                </figure>
            </section>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                {{-- Follow-ups due --}}
                <section class="card p-6">
                    <div class="flex items-baseline justify-between">
                        <h2 class="font-semibold text-ink">{{ $followUpsScope === 'mine' ? 'My follow-ups due' : 'Follow-ups due' }}</h2>
                        <a href="{{ route('interactions.index', ['follow_up' => 'due']) }}" class="text-sm text-brand-text hover:underline">All</a>
                    </div>
                    <ul class="mt-3 divide-y divide-line text-sm">
                        @forelse ($followUps as $interaction)
                            <li class="py-2">
                                <a href="{{ route('customers.show', $interaction->customer) }}" class="font-medium text-brand-text hover:underline">{{ $interaction->customer->name }}</a>
                                <div class="mt-1 flex flex-wrap items-center gap-2">
                                    @include('interactions._follow-up')
                                </div>
                                <p class="mt-1 text-muted">{{ Str::limit($interaction->notes, 70) }}</p>
                            </li>
                        @empty
                            <li class="py-6 text-center text-muted">Nothing due. Nice.</li>
                        @endforelse
                    </ul>
                </section>

                {{-- Active tickets --}}
                <section class="card p-6">
                    <div class="flex items-baseline justify-between">
                        <h2 class="font-semibold text-ink">{{ $ticketsScope === 'mine' ? 'My active tickets' : 'Most urgent tickets' }}</h2>
                        <a href="{{ route('tickets.index', $ticketsScope === 'mine' ? ['assigned' => auth()->id()] : []) }}" class="text-sm text-brand-text hover:underline">All</a>
                    </div>
                    <ul class="mt-3 divide-y divide-line text-sm">
                        @forelse ($tickets as $ticket)
                            <li class="py-2">
                                <a href="{{ route('tickets.show', $ticket) }}" class="font-medium text-brand-text hover:underline">#{{ $ticket->id }} {{ $ticket->title }}</a>
                                <div class="mt-1 flex flex-wrap items-center gap-2">
                                    @include('tickets._badges')
                                    <span class="text-muted">{{ $ticket->customer->name }}</span>
                                </div>
                            </li>
                        @empty
                            <li class="py-6 text-center text-muted">No active tickets.</li>
                        @endforelse
                    </ul>
                </section>

                {{-- Recent interactions --}}
                <section class="card p-6">
                    <div class="flex items-baseline justify-between">
                        <h2 class="font-semibold text-ink">Recent interactions</h2>
                        <a href="{{ route('interactions.index') }}" class="text-sm text-brand-text hover:underline">All</a>
                    </div>
                    <ul class="mt-3 divide-y divide-line text-sm">
                        @forelse ($recent as $interaction)
                            <li class="py-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $interaction->type->badgeClasses() }}">{{ $interaction->type->label() }}</span>
                                    <a href="{{ route('customers.show', $interaction->customer) }}" class="font-medium text-brand-text hover:underline">{{ $interaction->customer->name }}</a>
                                </div>
                                <p class="mt-1 text-muted">{{ Str::limit($interaction->notes, 70) }}</p>
                                <p class="text-xs text-muted">{{ $interaction->occurred_at->diffForHumans() }} · {{ $interaction->user?->name ?? 'former staff' }}</p>
                            </li>
                        @empty
                            <li class="py-6 text-center text-muted">No interactions yet.</li>
                        @endforelse
                    </ul>
                </section>
            </div>
        </div>
    </div>
</x-app-layout>
