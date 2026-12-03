<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <a href="{{ route('tickets.index') }}" class="text-sm text-gray-500 hover:underline">← Tickets</a>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">#{{ $ticket->id }} {{ $ticket->title }}</h2>
                <div class="mt-2 flex gap-2">@include('tickets._badges')</div>
            </div>
            @can('update', $ticket)
            <a href="{{ route('tickets.edit', $ticket) }}" class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md text-xs font-semibold text-gray-700 uppercase tracking-widest hover:bg-gray-50">Edit</a>
            @endcan
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 grid grid-cols-1 gap-6 lg:grid-cols-3">
            <div class="lg:col-span-2 self-start bg-white shadow-sm sm:rounded-lg p-6">
                <h3 class="text-sm text-gray-500">Description</h3>
                <p class="mt-2 whitespace-pre-line text-gray-900">{{ $ticket->description }}</p>
            </div>

            <div class="space-y-6">
                {{-- Quick update: the two things that change most (support team and admins only) --}}
                @can('update', $ticket)
                <form method="POST" action="{{ route('tickets.quick-update', $ticket) }}" class="bg-white shadow-sm sm:rounded-lg p-6 space-y-4">
                    @csrf
                    @method('PATCH')
                    <div>
                        <x-input-label for="quick_status" value="Status" />
                        <select id="quick_status" name="status" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            @foreach (\App\Enums\TicketStatus::cases() as $status)
                                <option value="{{ $status->value }}" @selected($ticket->status === $status)>{{ $status->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <x-input-label for="quick_assigned" value="Assigned to" />
                        <select id="quick_assigned" name="assigned_to" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">Unassigned</option>
                            @foreach ($staff as $member)
                                <option value="{{ $member->id }}" @selected($ticket->assigned_to === $member->id)>{{ $member->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <x-primary-button>Update</x-primary-button>
                </form>
                @else
                    <p class="bg-white shadow-sm sm:rounded-lg p-6 text-sm text-gray-600">
                        Assigned to <strong>{{ $ticket->assignee?->name ?? 'nobody yet' }}</strong>. Only the support team can change status or assignee.
                    </p>
                @endcan

                <dl class="bg-white shadow-sm sm:rounded-lg p-6 space-y-4 text-sm">
                    <div><dt class="text-gray-500">Customer</dt><dd class="mt-1 font-medium"><a href="{{ route('customers.show', $ticket->customer) }}" class="text-indigo-700 hover:underline">{{ $ticket->customer->name }}</a> · {{ $ticket->customer->phone }}</dd></div>
                    <div><dt class="text-gray-500">Created</dt><dd class="mt-1">{{ $ticket->created_at->format('j M Y, g:i a') }}@if ($ticket->creator) by {{ $ticket->creator->name }}@endif</dd></div>
                    @if ($ticket->resolved_at)
                        <div><dt class="text-gray-500">Resolved</dt><dd class="mt-1">{{ $ticket->resolved_at->format('j M Y, g:i a') }} ({{ $ticket->created_at->diffForHumans($ticket->resolved_at, true) }} after opening)</dd></div>
                    @endif
                    <div><dt class="text-gray-500">Last updated</dt><dd class="mt-1">{{ $ticket->updated_at->diffForHumans() }}</dd></div>
                </dl>
            </div>
        </div>
    </div>
</x-app-layout>
