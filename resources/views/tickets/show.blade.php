<x-app-layout>
    <x-slot name="title">#{{ $ticket->id }} {{ $ticket->title }}</x-slot>
    <x-slot name="header">
        <x-back-link :fallback="route('tickets.index')" fallback-label="tickets" />
        <x-page-header :crumbs="[['Tickets', route('tickets.index')]]" :heading="'#'.$ticket->id.' '.$ticket->title">
            <div class="mt-2 flex flex-wrap items-center gap-2">@include('tickets._badges')</div>
            @can('update', $ticket)
                <x-slot name="actions">
                    <a href="{{ route('tickets.edit', $ticket) }}" class="btn btn-secondary"><x-icon name="pencil" class="h-4 w-4" />Edit</a>
                </x-slot>
            @endcan
        </x-page-header>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 gap-6 lg:grid-cols-3">
            <div class="lg:col-span-2 self-start card p-6">
                <h2 class="text-sm text-muted">Description</h2>
                <p class="mt-2 whitespace-pre-line text-ink">{{ $ticket->description }}</p>
            </div>

            <div class="space-y-6">
                {{-- Quick update: the two things that change most (support team and admins only) --}}
                @can('update', $ticket)
                <form method="POST" action="{{ route('tickets.quick-update', $ticket) }}" class="card p-6 space-y-4">
                    @csrf
                    @method('PATCH')
                    <div>
                        <x-input-label for="quick_status" value="Status" />
                        <select id="quick_status" name="status" class="field mt-1 block w-full">
                            @foreach (\App\Enums\TicketStatus::cases() as $status)
                                <option value="{{ $status->value }}" @selected($ticket->status === $status)>{{ $status->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <x-input-label for="quick_assigned" value="Assigned to" />
                        <select id="quick_assigned" name="assigned_to" class="field mt-1 block w-full">
                            <option value="">Unassigned</option>
                            @foreach ($staff as $member)
                                <option value="{{ $member->id }}" @selected($ticket->assigned_to === $member->id)>{{ $member->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <x-primary-button>Update</x-primary-button>
                </form>
                @else
                    <p class="card p-6 text-sm text-muted">
                        Assigned to <strong>{{ $ticket->assignee?->name ?? 'nobody yet' }}</strong>. Only the support team can change status or assignee.
                    </p>
                @endcan

                <dl class="card p-6 space-y-4 text-sm">
                    <div><dt class="text-muted">Customer</dt><dd class="mt-1 font-medium"><a href="{{ route('customers.show', $ticket->customer) }}" class="text-brand-text hover:underline">{{ $ticket->customer->name }}</a> · {{ $ticket->customer->phone }}</dd></div>
                    <div><dt class="text-muted">Created</dt><dd class="mt-1">{{ $ticket->created_at->format('j M Y, g:i a') }}@if ($ticket->creator) by {{ $ticket->creator->name }}@endif</dd></div>
                    @if ($ticket->resolved_at)
                        <div><dt class="text-muted">Resolved</dt><dd class="mt-1">{{ $ticket->resolved_at->format('j M Y, g:i a') }} ({{ $ticket->created_at->diffForHumans($ticket->resolved_at, true) }} after opening)</dd></div>
                    @endif
                    <div><dt class="text-muted">Last updated</dt><dd class="mt-1">{{ $ticket->updated_at->diffForHumans() }}</dd></div>
                </dl>
            </div>
        </div>
    </div>
</x-app-layout>
