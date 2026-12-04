<x-app-layout>
    <x-slot name="title">Tickets</x-slot>
    <x-slot name="header">
        <x-page-header eyebrow="Tickets" heading="Helpdesk tickets">
            <p class="mt-1 text-sm text-muted">Filter by status, priority or who it's assigned to.</p>
            @can('create', App\Models\Ticket::class)
                <x-slot name="actions">
                    <a href="{{ route('tickets.create') }}" class="btn btn-primary"><x-icon name="plus" class="h-4 w-4" />New ticket</a>
                </x-slot>
            @endcan
        </x-page-header>
    </x-slot>

    @php($field = 'field')
    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">

            {{-- Status tabs with counts --}}
            <div class="flex flex-wrap gap-2 text-sm">
                @php($tabs = ['active' => ['Active', ($counts['open'] ?? 0) + ($counts['in_progress'] ?? 0)]]
                    + collect(\App\Enums\TicketStatus::cases())->mapWithKeys(fn ($s) => [$s->value => [$s->label(), $counts[$s->value] ?? 0]])->all()
                    + ['all' => ['All', $counts->sum()]])
                @foreach ($tabs as $value => [$label, $count])
                    <a href="{{ route('tickets.index', array_merge(request()->except('page'), ['status' => $value])) }}"
                       class="chip {{ $filters['status'] === $value ? 'chip-active' : '' }}">
                        {{ $label }} <span class="opacity-70">{{ $count }}</span>
                    </a>
                @endforeach
            </div>

            {{-- Every box has its name above it, in words, and choosing in a list applies it at once
                 (data-auto-submit, resources/js/app.js); the button is for the typed search. --}}
            <form method="GET" action="{{ route('tickets.index') }}" data-auto-submit class="flex flex-wrap items-end gap-3">
                <input type="hidden" name="status" value="{{ $filters['status'] }}">
                <div class="flex-1 min-w-[14rem]">
                    <label for="q" class="block text-sm font-medium text-muted">Search</label>
                    <input id="q" name="q" type="search" value="{{ $filters['q'] ?? '' }}" placeholder="Title or customer name" class="mt-1 w-full {{ $field }}">
                </div>
                <div>
                    <label for="priority" class="block text-sm font-medium text-muted">Priority</label>
                    <select id="priority" name="priority" class="mt-1 {{ $field }}">
                        <option value="">Any priority</option>
                        @foreach (\App\Enums\TicketPriority::cases() as $p)
                            <option value="{{ $p->value }}" @selected(($filters['priority'] ?? null) === $p->value)>{{ $p->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="assigned" class="block text-sm font-medium text-muted">Assigned to</label>
                    <select id="assigned" name="assigned" class="mt-1 {{ $field }}">
                        <option value="">Anyone</option>
                        <option value="{{ auth()->id() }}" @selected(($filters['assigned'] ?? null) == auth()->id())>Assigned to me</option>
                        <option value="unassigned" @selected(($filters['assigned'] ?? null) === 'unassigned')>Unassigned</option>
                        @foreach ($staff->where('id', '!=', auth()->id()) as $member)
                            <option value="{{ $member->id }}" @selected(($filters['assigned'] ?? null) == $member->id)>{{ $member->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="sort" class="block text-sm font-medium text-muted">Show first</label>
                    <select id="sort" name="sort" class="mt-1 {{ $field }}">
                        <option value="priority" @selected($sort === 'priority')>Most urgent</option>
                        <option value="newest" @selected($sort === 'newest')>Newest</option>
                        <option value="oldest" @selected($sort === 'oldest')>Oldest</option>
                    </select>
                </div>
                <x-primary-button>Search</x-primary-button>
            </form>

            <div class="card overflow-x-auto">
                <table class="table-stack min-w-full divide-y divide-line text-sm">
                    <thead class="table-head">
                        <tr>
                            <th scope="col" class="px-4 py-3">#</th>
                            <th scope="col" class="px-4 py-3">Title</th>
                            <th scope="col" class="px-4 py-3">Customer</th>
                            <th scope="col" class="px-4 py-3">Status</th>
                            <th scope="col" class="px-4 py-3">Assigned to</th>
                            <th scope="col" class="px-4 py-3">Created</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @forelse ($tickets as $ticket)
                            <tr class="hover:bg-tint">
                                <td class="stack-hide px-4 py-3 text-muted">{{ $ticket->id }}</td>
                                <td class="stack-title px-4 py-3 font-medium"><a href="{{ route('tickets.show', $ticket) }}" class="text-brand-text hover:underline">{{ $ticket->title }}</a></td>
                                <td class="px-4 py-3" data-label="Customer">{{ $ticket->customer->name }}</td>
                                <td class="px-4 py-3 whitespace-nowrap" data-label="Status">@include('tickets._badges')</td>
                                <td class="px-4 py-3 whitespace-nowrap" data-label="Assigned to">@if ($ticket->assignee){{ $ticket->assignee->name }}@else<span class="text-faint">Unassigned</span>@endif</td>
                                <td class="px-4 py-3 whitespace-nowrap text-muted" data-label="Created">{{ $ticket->created_at->diffForHumans() }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-10 text-center text-muted">No tickets match these filters.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div>{{ $tickets->links() }}</div>
        </div>
    </div>
</x-app-layout>
