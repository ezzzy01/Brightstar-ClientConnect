<x-app-layout>
    <x-slot name="title">{{ $customer->name }}</x-slot>
    <x-slot name="header">
        @php
            $interactions = $customer->interactions->count();
            $tickets = $customer->tickets->count();
            // Deleting a customer deletes their interactions and tickets too (cascade in the database), so say so.
            $alsoDeleted = collect([
                $interactions ? $interactions.' '.Str::plural('interaction', $interactions) : null,
                $tickets ? $tickets.' '.Str::plural('ticket', $tickets) : null,
            ])->filter()->join(' and ');
        @endphp
        <x-back-link :fallback="route('customers.index')" fallback-label="customers" />
        <x-page-header :crumbs="[['Customers', route('customers.index')]]" :heading="$customer->name">
            <x-slot name="media">
                {{-- Initials: first letters of the first two words of the name --}}
                <span class="hidden h-14 w-14 shrink-0 items-center justify-center rounded-full bg-brand-soft text-lg font-bold text-brand-text sm:flex" aria-hidden="true">
                    {{ Str::upper(collect(explode(' ', $customer->name))->take(2)->map(fn ($w) => Str::substr($w, 0, 1))->join('')) }}
                </span>
            </x-slot>
            <p class="mt-1 text-sm text-muted">{{ $interactions }} {{ Str::plural('interaction', $interactions) }} · {{ $tickets }} {{ Str::plural('ticket', $tickets) }}</p>
            <x-slot name="actions">
                @can('create', App\Models\Ticket::class)
                    <a href="{{ route('tickets.create', ['customer' => $customer->id]) }}" class="btn btn-primary"><x-icon name="plus" class="h-4 w-4" />New ticket</a>
                @endcan
                @can('update', $customer)
                    <a href="{{ route('customers.edit', $customer) }}" class="btn btn-secondary"><x-icon name="pencil" class="h-4 w-4" />Edit</a>
                @endcan
                @can('delete', $customer)
                    <form method="POST" action="{{ route('customers.destroy', $customer) }}" data-confirm-button="Delete customer"
                          data-confirm="Delete {{ $customer->name }}?{{ $alsoDeleted ? " Their {$alsoDeleted} will be deleted too." : '' }} This can't be undone.">
                        @csrf
                        @method('DELETE')
                        <x-danger-button><x-icon name="trash" class="h-4 w-4" />Delete</x-danger-button>
                    </form>
                @endcan
            </x-slot>
        </x-page-header>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <div class="card p-6">
                <dl class="grid grid-cols-1 gap-x-6 gap-y-5 sm:grid-cols-2 text-sm">
                    <div><dt class="text-muted">Phone</dt><dd class="mt-1 font-medium">{{ $customer->phone }}</dd></div>
                    <div><dt class="text-muted">Email</dt><dd class="mt-1 font-medium">
                        @if ($customer->email)<a href="mailto:{{ $customer->email }}" class="text-brand-text hover:underline">{{ $customer->email }}</a>@else — @endif
                    </dd></div>
                    <div><dt class="text-muted">ID number</dt><dd class="mt-1 font-medium"><x-id-number :customer="$customer" /></dd></div>
                    <div><dt class="text-muted">Added</dt><dd class="mt-1">{{ $customer->created_at->format('j M Y, g:i a') }}@if ($customer->creator) by {{ $customer->creator->name }}@endif</dd></div>
                    <div class="sm:col-span-2"><dt class="text-muted">Address</dt><dd class="mt-1 whitespace-pre-line">{{ $customer->address ?? '—' }}</dd></div>
                    <div class="sm:col-span-2"><dt class="text-muted">Notes</dt><dd class="mt-1 whitespace-pre-line">{{ $customer->notes ?? '—' }}</dd></div>
                </dl>
            </div>

            {{-- AI summary (local model): fetched only when the button is clicked --}}
            @if (config('services.ollama.enabled'))
                <section data-ai-summary data-url="{{ route('ai.customer-summary', $customer) }}" class="card border-l-4 border-l-brand p-6">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 class="flex items-center gap-2 font-semibold text-ink">
                                <svg class="h-5 w-5 text-brand-text" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2l1.9 5.6L19.5 9.5l-5.6 1.9L12 17l-1.9-5.6L4.5 9.5l5.6-1.9L12 2zm7 11l.9 2.6 2.6.9-2.6.9L19 20l-.9-2.6-2.6-.9 2.6-.9L19 13z"/></svg>
                                AI summary
                            </h2>
                            <p class="text-sm text-muted">Reads this customer's history with a local AI model. Nothing leaves this server; ID number, phone and address are not sent.</p>
                        </div>
                        <x-secondary-button type="button">Summarise with AI</x-secondary-button>
                    </div>
                    <p data-ai-error role="alert" class="mt-3 text-sm text-bad"></p>
                    <div data-ai-output hidden class="mt-4 space-y-3 text-sm" aria-live="polite">
                        <p data-field="summary" class="text-ink"></p>
                        <p><span class="font-medium text-ink">Next step:</span> <span data-field="next_step"></span></p>
                        <p><span class="font-medium text-ink">Mood:</span> <span data-field="sentiment"></span></p>
                        <p class="text-xs text-muted">AI-generated from the notes below. Check before acting on it.</p>
                    </div>
                </section>
            @endif

            {{-- Helpdesk tickets for this customer --}}
            @if ($customer->tickets->isNotEmpty())
                <div class="card p-6">
                    <h2 class="font-semibold text-ink">Tickets <span class="text-muted font-normal">({{ $customer->tickets->count() }})</span></h2>
                    <ul class="mt-3 divide-y divide-line text-sm">
                        @foreach ($customer->tickets as $ticket)
                            <li class="flex flex-wrap items-center gap-3 py-2">
                                <a href="{{ route('tickets.show', $ticket) }}" class="font-medium text-brand-text hover:underline">#{{ $ticket->id }} {{ $ticket->title }}</a>
                                @include('tickets._badges')
                                <span class="text-muted">{{ $ticket->created_at->format('j M Y') }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Log a new interaction --}}
            <form method="POST" action="{{ route('customers.interactions.store', $customer) }}" class="card p-6 space-y-4">
                @csrf
                <h2 class="font-semibold text-ink">Log an interaction</h2>
                @include('interactions._form', ['interaction' => new \App\Models\Interaction])
                <x-primary-button>Save interaction</x-primary-button>
            </form>

            {{-- Timeline, newest first --}}
            <div class="card p-6">
                <h2 class="font-semibold text-ink">History <span class="text-muted font-normal">({{ $customer->interactions->count() }})</span></h2>
                <ol class="mt-4 space-y-5 border-s border-line ms-2">
                    @forelse ($customer->interactions as $interaction)
                        <li class="ms-5 relative">
                            <span class="absolute -start-[1.65rem] top-1.5 h-2.5 w-2.5 rounded-full bg-brand ring-4 ring-surface"></span>
                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm">
                                <span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $interaction->type->badgeClasses() }}">{{ $interaction->type->label() }}</span>
                                <time datetime="{{ $interaction->occurred_at->toIso8601String() }}" class="text-muted">{{ $interaction->occurred_at->format('j M Y, g:i a') }}</time>
                                <span class="text-muted">by {{ $interaction->user?->name ?? 'former staff' }}</span>
                                @include('interactions._follow-up')
                                @can('update', $interaction)
                                    <a href="{{ route('interactions.edit', $interaction) }}" class="text-xs text-muted hover:underline">Edit</a>
                                @endcan
                            </div>
                            <p class="mt-1 text-sm text-ink whitespace-pre-line">{{ $interaction->notes }}</p>
                        </li>
                    @empty
                        <li class="ms-5 text-sm text-muted">No interactions yet. Log the first one above.</li>
                    @endforelse
                </ol>
            </div>
        </div>
    </div>
</x-app-layout>
