<x-app-layout>
    <x-slot name="title">{{ $report->title() }}</x-slot>
    <x-slot name="header">
        <x-page-header :back="route('reports.index')" :heading="$report->title()">
            <p class="mt-1 text-sm text-muted">Filter the records, check the preview, then download every matching row as CSV (for Excel) or PDF.</p>
        </x-page-header>
    </x-slot>

    @php($field = 'field mt-1 block w-full')
    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            {{-- Report type tabs (only the ones this user may run) --}}
            <nav class="flex gap-2 text-sm" aria-label="Report type">
                @foreach (['tickets' => 'Tickets', 'customers' => 'Customers'] as $value => $label)
                    @can("export-{$value}")
                        <a href="{{ route('reports.show', $value) }}" @if ($type === $value) aria-current="page" @endif
                           class="chip {{ $type === $value ? 'chip-active' : '' }}">{{ $label }}</a>
                    @endcan
                @endforeach
            </nav>

            {{-- Filters: a GET form, so the URL holds the filters and the download links reuse them --}}
            <form method="GET" action="{{ route('reports.show', $type) }}" class="card p-6">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <x-input-label for="from" value="Created from" />
                        <x-text-input id="from" name="from" type="date" class="mt-1 block w-full" :value="$filters['from'] ?? ''" />
                        <x-input-error :messages="$errors->get('from')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="to" value="Created to" />
                        <x-text-input id="to" name="to" type="date" class="mt-1 block w-full" :value="$filters['to'] ?? ''" />
                        <x-input-error :messages="$errors->get('to')" class="mt-2" />
                    </div>

                    @if ($type === 'tickets')
                        <div>
                            <x-input-label for="status" value="Status" />
                            <select id="status" name="status" class="{{ $field }}">
                                <option value="">All</option>
                                <option value="active" @selected(($filters['status'] ?? '') === 'active')>Active (open + in progress)</option>
                                @foreach (\App\Enums\TicketStatus::cases() as $s)
                                    <option value="{{ $s->value }}" @selected(($filters['status'] ?? '') === $s->value)>{{ $s->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <x-input-label for="priority" value="Priority" />
                            <select id="priority" name="priority" class="{{ $field }}">
                                <option value="">Any</option>
                                @foreach (\App\Enums\TicketPriority::cases() as $p)
                                    <option value="{{ $p->value }}" @selected(($filters['priority'] ?? '') === $p->value)>{{ $p->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <x-input-label for="assigned" value="Assigned to" />
                            <select id="assigned" name="assigned" class="{{ $field }}">
                                <option value="">Anyone</option>
                                <option value="unassigned" @selected(($filters['assigned'] ?? '') === 'unassigned')>Unassigned</option>
                                @foreach ($staff as $member)
                                    <option value="{{ $member->id }}" @selected(($filters['assigned'] ?? '') == $member->id)>{{ $member->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    @else
                        <div>
                            <x-input-label for="activity" value="Show" />
                            <select id="activity" name="activity" class="{{ $field }}">
                                <option value="">All customers</option>
                                <option value="active_tickets" @selected(($filters['activity'] ?? '') === 'active_tickets')>With active tickets</option>
                                <option value="never_contacted" @selected(($filters['activity'] ?? '') === 'never_contacted')>Never contacted</option>
                            </select>
                        </div>
                    @endif

                    <div class="{{ $type === 'tickets' ? 'lg:col-span-3' : '' }}">
                        <x-input-label for="q" :value="$type === 'tickets' ? 'Title or customer name' : 'Name, email, phone or ID'" />
                        <x-text-input id="q" name="q" type="search" class="mt-1 block w-full" :value="$filters['q'] ?? ''" />
                    </div>
                </div>
                <div class="mt-4 flex items-center gap-3">
                    <x-primary-button>Apply filters</x-primary-button>
                    <a href="{{ route('reports.show', $type) }}" class="text-sm text-muted underline">Reset</a>
                </div>
            </form>

            {{-- Summary + downloads --}}
            <section class="card p-6 space-y-4">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h2 class="font-semibold text-ink">Summary</h2>
                        <p class="text-sm text-muted">{{ $report->describeFilters() }}</p>
                    </div>
                    <div class="flex gap-2">
                        <a href="{{ route('reports.csv', ['type' => $type] + $filters) }}"
                           class="btn btn-primary"><x-icon name="download" class="h-4 w-4" />Download CSV</a>
                        <a href="{{ route('reports.pdf', ['type' => $type] + $filters) }}"
                           class="btn btn-secondary"><x-icon name="download" class="h-4 w-4" />Download PDF</a>
                    </div>
                </div>
                <dl class="grid grid-cols-2 gap-4 sm:grid-cols-4">
                    @foreach ($report->summary() as $label => $value)
                        <div class="rounded-md bg-sunken p-4">
                            <dt class="eyebrow">{{ $label }}</dt>
                            <dd class="mt-2 text-3xl font-bold tracking-tight text-ink tabular-nums">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
                @if ($total > \App\Http\Controllers\ReportController::PDF_ROW_LIMIT)
                    <p class="text-sm text-warn">The PDF shows the first {{ \App\Http\Controllers\ReportController::PDF_ROW_LIMIT }} rows; the CSV has all {{ $total }}.</p>
                @endif
            </section>

            {{-- Preview --}}
            <section class="card overflow-x-auto">
                <div class="px-4 py-3 text-sm text-muted border-b border-line">
                    Preview: {{ min($total, 15) }} of {{ $total }} {{ Str::plural('row', $total) }}
                </div>
                <table class="min-w-full divide-y divide-line text-sm">
                    <thead class="table-head">
                        <tr>
                            @foreach ($report->headings() as $heading)
                                <th scope="col" class="px-3 py-2 whitespace-nowrap">{{ $heading }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @forelse ($preview as $row)
                            <tr>
                                @foreach ($row as $cell)
                                    <td class="px-3 py-2 whitespace-nowrap max-w-xs truncate">{{ $cell ?? '—' }}</td>
                                @endforeach
                            </tr>
                        @empty
                            <tr><td colspan="{{ count($report->headings()) }}" class="px-4 py-10 text-center text-muted">No records match these filters.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </section>
        </div>
    </div>
</x-app-layout>
