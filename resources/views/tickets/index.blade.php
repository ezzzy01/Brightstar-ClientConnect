<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="text-2xl font-extrabold tracking-tight text-ink">Tickets</h2>
            <a href="{{ route('tickets.create') }}" class="btn btn-primary">+ New ticket</a>
        </div>
    </x-slot>

    @php($field = 'field')
    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">

            {{-- Status tabs with counts --}}
            <div class="flex flex-wrap gap-2 px-4 sm:px-0 text-sm">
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

            <form method="GET" action="{{ route('tickets.index') }}" class="flex flex-wrap gap-2 px-4 sm:px-0">
                <input type="hidden" name="status" value="{{ $filters['status'] }}">
                <label for="q" class="sr-only">Search</label>
                <input id="q" name="q" type="search" value="{{ $filters['q'] ?? '' }}" placeholder="Title or customer name" class="flex-1 min-w-[14rem] {{ $field }}">
                <label for="priority" class="sr-only">Priority</label>
                <select id="priority" name="priority" class="{{ $field }}">
                    <option value="">Any priority</option>
                    @foreach (\App\Enums\TicketPriority::cases() as $p)
                        <option value="{{ $p->value }}" @selected(($filters['priority'] ?? null) === $p->value)>{{ $p->label() }}</option>
                    @endforeach
                </select>
                <label for="assigned" class="sr-only">Assigned to</label>
                <select id="assigned" name="assigned" class="{{ $field }}">
                    <option value="">Anyone</option>
                    <option value="{{ auth()->id() }}" @selected(($filters['assigned'] ?? null) == auth()->id())>Assigned to me</option>
                    <option value="unassigned" @selected(($filters['assigned'] ?? null) === 'unassigned')>Unassigned</option>
                    @foreach ($staff->where('id', '!=', auth()->id()) as $member)
                        <option value="{{ $member->id }}" @selected(($filters['assigned'] ?? null) == $member->id)>{{ $member->name }}</option>
                    @endforeach
                </select>
                <label for="sort" class="sr-only">Sort</label>
                <select id="sort" name="sort" class="{{ $field }}">
                    <option value="priority" @selected($sort === 'priority')>Priority</option>
                    <option value="newest" @selected($sort === 'newest')>Newest</option>
                    <option value="oldest" @selected($sort === 'oldest')>Oldest</option>
                </select>
                <x-primary-button>Filter</x-primary-button>
            </form>

            <div class="card overflow-x-auto">
                <table class="min-w-full divide-y divide-line text-sm">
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
                                <td class="px-4 py-3 text-muted">{{ $ticket->id }}</td>
                                <td class="px-4 py-3 font-medium"><a href="{{ route('tickets.show', $ticket) }}" class="text-brand-text hover:underline">{{ $ticket->title }}</a></td>
                                <td class="px-4 py-3">{{ $ticket->customer->name }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">@include('tickets._badges')</td>
                                <td class="px-4 py-3 whitespace-nowrap">{!! $ticket->assignee ? e($ticket->assignee->name) : '<span class="text-faint">Unassigned</span>' !!}</td>
                                <td class="px-4 py-3 whitespace-nowrap text-muted">{{ $ticket->created_at->diffForHumans() }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-10 text-center text-muted">No tickets match these filters.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-4 sm:px-0">{{ $tickets->links() }}</div>
        </div>
    </div>
</x-app-layout>
