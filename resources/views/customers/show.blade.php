<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <a href="{{ route('customers.index') }}" class="text-sm text-gray-500 hover:underline">← Customers</a>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $customer->name }}</h2>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('tickets.create', ['customer' => $customer->id]) }}"
                   class="inline-flex items-center px-4 py-2 bg-gray-800 rounded-md text-xs font-semibold text-white uppercase tracking-widest hover:bg-gray-700">
                    + New ticket
                </a>
                <a href="{{ route('customers.edit', $customer) }}"
                   class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md text-xs font-semibold text-gray-700 uppercase tracking-widest hover:bg-gray-50">
                    Edit
                </a>
                @can('delete', $customer)
                <form method="POST" action="{{ route('customers.destroy', $customer) }}"
                      onsubmit="return confirm('Delete {{ addslashes($customer->name) }} and all {{ $customer->interactions->count() }} interactions? This cannot be undone.');">
                    @csrf
                    @method('DELETE')
                    <x-danger-button>Delete</x-danger-button>
                </form>
                @endcan
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <dl class="grid grid-cols-1 gap-x-6 gap-y-5 sm:grid-cols-2 text-sm">
                    <div><dt class="text-gray-500">Phone</dt><dd class="mt-1 font-medium">{{ $customer->phone }}</dd></div>
                    <div><dt class="text-gray-500">Email</dt><dd class="mt-1 font-medium">
                        @if ($customer->email)<a href="mailto:{{ $customer->email }}" class="text-indigo-700 hover:underline">{{ $customer->email }}</a>@else — @endif
                    </dd></div>
                    <div><dt class="text-gray-500">ID number</dt><dd class="mt-1 font-medium">{{ $customer->id_number ?? '—' }}</dd></div>
                    <div><dt class="text-gray-500">Added</dt><dd class="mt-1">{{ $customer->created_at->format('j M Y, g:i a') }}@if ($customer->creator) by {{ $customer->creator->name }}@endif</dd></div>
                    <div class="sm:col-span-2"><dt class="text-gray-500">Address</dt><dd class="mt-1 whitespace-pre-line">{{ $customer->address ?? '—' }}</dd></div>
                    <div class="sm:col-span-2"><dt class="text-gray-500">Notes</dt><dd class="mt-1 whitespace-pre-line">{{ $customer->notes ?? '—' }}</dd></div>
                </dl>
            </div>

            {{-- AI summary (local model): fetched only when the button is clicked --}}
            @if (config('services.ollama.enabled'))
                <section data-ai-summary data-url="{{ route('ai.customer-summary', $customer) }}" class="bg-white shadow-sm sm:rounded-lg p-6">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h3 class="font-semibold text-gray-800">AI summary</h3>
                            <p class="text-sm text-gray-500">Reads this customer's history with a local AI model. Nothing leaves this server; ID number, phone and address are not sent.</p>
                        </div>
                        <x-secondary-button type="button">Summarise with AI</x-secondary-button>
                    </div>
                    <p data-ai-error role="alert" class="mt-3 text-sm text-red-700"></p>
                    <div data-ai-output hidden class="mt-4 space-y-3 text-sm" aria-live="polite">
                        <p data-field="summary" class="text-gray-900"></p>
                        <p><span class="font-medium text-gray-700">Next step:</span> <span data-field="next_step"></span></p>
                        <p><span class="font-medium text-gray-700">Mood:</span> <span data-field="sentiment"></span></p>
                        <p class="text-xs text-gray-500">AI-generated from the notes below. Check before acting on it.</p>
                    </div>
                </section>
            @endif

            {{-- Helpdesk tickets for this customer --}}
            @if ($customer->tickets->isNotEmpty())
                <div class="bg-white shadow-sm sm:rounded-lg p-6">
                    <h3 class="font-semibold text-gray-800">Tickets <span class="text-gray-500 font-normal">({{ $customer->tickets->count() }})</span></h3>
                    <ul class="mt-3 divide-y divide-gray-100 text-sm">
                        @foreach ($customer->tickets as $ticket)
                            <li class="flex flex-wrap items-center gap-3 py-2">
                                <a href="{{ route('tickets.show', $ticket) }}" class="font-medium text-indigo-700 hover:underline">#{{ $ticket->id }} {{ $ticket->title }}</a>
                                @include('tickets._badges')
                                <span class="text-gray-500">{{ $ticket->created_at->format('j M Y') }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Log a new interaction --}}
            <form method="POST" action="{{ route('customers.interactions.store', $customer) }}" class="bg-white shadow-sm sm:rounded-lg p-6 space-y-4">
                @csrf
                <h3 class="font-semibold text-gray-800">Log an interaction</h3>
                @include('interactions._form', ['interaction' => new \App\Models\Interaction])
                <x-primary-button>Save interaction</x-primary-button>
            </form>

            {{-- Timeline, newest first --}}
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <h3 class="font-semibold text-gray-800">History <span class="text-gray-500 font-normal">({{ $customer->interactions->count() }})</span></h3>
                <ol class="mt-4 space-y-5 border-s border-gray-200 ms-2">
                    @forelse ($customer->interactions as $interaction)
                        <li class="ms-5 relative">
                            <span class="absolute -start-[1.65rem] top-1.5 h-2.5 w-2.5 rounded-full bg-indigo-400 ring-4 ring-white"></span>
                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm">
                                <span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $interaction->type->badgeClasses() }}">{{ $interaction->type->label() }}</span>
                                <time datetime="{{ $interaction->occurred_at->toIso8601String() }}" class="text-gray-600">{{ $interaction->occurred_at->format('j M Y, g:i a') }}</time>
                                <span class="text-gray-500">by {{ $interaction->user?->name ?? 'former staff' }}</span>
                                @include('interactions._follow-up')
                                @can('update', $interaction)
                                    <a href="{{ route('interactions.edit', $interaction) }}" class="text-xs text-gray-500 hover:underline">Edit</a>
                                @endcan
                            </div>
                            <p class="mt-1 text-sm text-gray-800 whitespace-pre-line">{{ $interaction->notes }}</p>
                        </li>
                    @empty
                        <li class="ms-5 text-sm text-gray-500">No interactions yet. Log the first one above.</li>
                    @endforelse
                </ol>
            </div>
        </div>
    </div>
</x-app-layout>
