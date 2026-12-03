<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-baseline justify-between gap-2">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Good {{ now()->hour < 12 ? 'morning' : (now()->hour < 18 ? 'afternoon' : 'evening') }}, {{ Str::before(auth()->user()->name, ' ') }}</h2>
            <p class="text-sm text-gray-500">{{ now()->format('l, j F Y') }}</p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @can('viewAny', App\Models\User::class)
                @php($waiting = App\Models\User::pending()->count())
                @if ($waiting)
                    <a href="{{ route('admin.users.index') }}" class="block rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900 hover:bg-amber-100">
                        {{ $waiting }} new {{ Str::plural('user', $waiting) }} waiting for approval →
                    </a>
                @endif
            @endcan

            {{-- Headline numbers: stat tiles, not charts --}}
            <section aria-label="Totals" class="grid grid-cols-2 gap-4 lg:grid-cols-4 px-4 sm:px-0">
                @php($tiles = [
                    ['Customers', $stats['customers'], "+{$stats['newCustomers']} this month", route('customers.index')],
                    ['Active tickets', $stats['activeTickets'], "{$stats['highPriority']} high priority", route('tickets.index')],
                    ['Follow-ups due', $stats['followUpsDue'], "{$stats['overdue']} overdue", route('interactions.index', ['follow_up' => 'due'])],
                    ['Interactions this week', $stats['interactionsThisWeek'], "{$stats['interactionsLastWeek']} last week", route('interactions.index')],
                ])
                @foreach ($tiles as [$label, $value, $note, $href])
                    <a href="{{ $href }}" class="rounded-lg bg-white p-5 shadow-sm hover:ring-2 hover:ring-indigo-100">
                        <div class="text-xs font-medium uppercase tracking-wide text-gray-500">{{ $label }}</div>
                        <div class="mt-2 text-3xl font-semibold text-gray-900">{{ $value }}</div>
                        <div class="mt-1 text-sm text-gray-500">{{ $note }}</div>
                    </a>
                @endforeach
            </section>

            {{-- Charts: filled in by resources/js/dashboard.js after the page loads --}}
            <section data-dashboard-charts data-url="{{ route('dashboard.charts') }}" class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <p data-chart-status class="lg:col-span-3 px-4 sm:px-0 text-sm text-gray-500" role="status">Loading charts…</p>

                <figure class="lg:col-span-2 bg-white shadow-sm sm:rounded-lg p-6">
                    <figcaption class="font-semibold text-gray-800">Interactions per week <span class="font-normal text-gray-500">· last 12 weeks</span></figcaption>
                    <div class="mt-4 h-64"><canvas id="chart-interactions" role="img" aria-label="Stacked bar chart of interactions per week by type. The same numbers are in the table below."></canvas></div>
                    <details class="mt-3 text-sm text-gray-600">
                        <summary class="cursor-pointer">View as table</summary>
                        <table id="table-interactions" class="mt-2 text-xs"></table>
                    </details>
                </figure>

                <figure class="bg-white shadow-sm sm:rounded-lg p-6">
                    <figcaption class="font-semibold text-gray-800">Active tickets by priority</figcaption>
                    <div class="mt-4 h-64"><canvas id="chart-priorities" role="img" aria-label="Bar chart of active tickets by priority. The same numbers are in the table below."></canvas></div>
                    <details class="mt-3 text-sm text-gray-600">
                        <summary class="cursor-pointer">View as table</summary>
                        <table id="table-priorities" class="mt-2 text-xs"></table>
                    </details>
                </figure>
            </section>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                {{-- Follow-ups due --}}
                <section class="bg-white shadow-sm sm:rounded-lg p-6">
                    <div class="flex items-baseline justify-between">
                        <h3 class="font-semibold text-gray-800">{{ $followUpsScope === 'mine' ? 'My follow-ups due' : 'Follow-ups due' }}</h3>
                        <a href="{{ route('interactions.index', ['follow_up' => 'due']) }}" class="text-sm text-indigo-700 hover:underline">All</a>
                    </div>
                    <ul class="mt-3 divide-y divide-gray-100 text-sm">
                        @forelse ($followUps as $interaction)
                            <li class="py-2">
                                <a href="{{ route('customers.show', $interaction->customer) }}" class="font-medium text-indigo-700 hover:underline">{{ $interaction->customer->name }}</a>
                                <div class="mt-1 flex flex-wrap items-center gap-2">
                                    @include('interactions._follow-up')
                                </div>
                                <p class="mt-1 text-gray-600">{{ Str::limit($interaction->notes, 70) }}</p>
                            </li>
                        @empty
                            <li class="py-6 text-center text-gray-500">Nothing due. Nice.</li>
                        @endforelse
                    </ul>
                </section>

                {{-- Active tickets --}}
                <section class="bg-white shadow-sm sm:rounded-lg p-6">
                    <div class="flex items-baseline justify-between">
                        <h3 class="font-semibold text-gray-800">{{ $ticketsScope === 'mine' ? 'My active tickets' : 'Most urgent tickets' }}</h3>
                        <a href="{{ route('tickets.index', $ticketsScope === 'mine' ? ['assigned' => auth()->id()] : []) }}" class="text-sm text-indigo-700 hover:underline">All</a>
                    </div>
                    <ul class="mt-3 divide-y divide-gray-100 text-sm">
                        @forelse ($tickets as $ticket)
                            <li class="py-2">
                                <a href="{{ route('tickets.show', $ticket) }}" class="font-medium text-indigo-700 hover:underline">#{{ $ticket->id }} {{ $ticket->title }}</a>
                                <div class="mt-1 flex flex-wrap items-center gap-2">
                                    @include('tickets._badges')
                                    <span class="text-gray-500">{{ $ticket->customer->name }}</span>
                                </div>
                            </li>
                        @empty
                            <li class="py-6 text-center text-gray-500">No active tickets.</li>
                        @endforelse
                    </ul>
                </section>

                {{-- Recent interactions --}}
                <section class="bg-white shadow-sm sm:rounded-lg p-6">
                    <div class="flex items-baseline justify-between">
                        <h3 class="font-semibold text-gray-800">Recent interactions</h3>
                        <a href="{{ route('interactions.index') }}" class="text-sm text-indigo-700 hover:underline">All</a>
                    </div>
                    <ul class="mt-3 divide-y divide-gray-100 text-sm">
                        @forelse ($recent as $interaction)
                            <li class="py-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $interaction->type->badgeClasses() }}">{{ $interaction->type->label() }}</span>
                                    <a href="{{ route('customers.show', $interaction->customer) }}" class="font-medium text-indigo-700 hover:underline">{{ $interaction->customer->name }}</a>
                                </div>
                                <p class="mt-1 text-gray-600">{{ Str::limit($interaction->notes, 70) }}</p>
                                <p class="text-xs text-gray-500">{{ $interaction->occurred_at->diffForHumans() }} · {{ $interaction->user?->name ?? 'former staff' }}</p>
                            </li>
                        @empty
                            <li class="py-6 text-center text-gray-500">No interactions yet.</li>
                        @endforelse
                    </ul>
                </section>
            </div>
        </div>
    </div>
</x-app-layout>
