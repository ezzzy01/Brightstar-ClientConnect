<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Reports</h2>
    </x-slot>

    @php($field = 'mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500')
    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            {{-- Report type tabs (only the ones this user may run) --}}
            <nav class="flex gap-2 px-4 sm:px-0 text-sm" aria-label="Report type">
                @foreach (['tickets' => 'Tickets', 'customers' => 'Customers'] as $value => $label)
                    @can("export-{$value}")
                        <a href="{{ route('reports.show', $value) }}" @if ($type === $value) aria-current="page" @endif
                           class="rounded-full px-3 py-1 {{ $type === $value ? 'bg-gray-800 text-white' : 'bg-white text-gray-700 border border-gray-300' }}">{{ $label }}</a>
                    @endcan
                @endforeach
            </nav>

            {{-- Filters: a GET form, so the URL holds the filters and the download links reuse them --}}
            <form method="GET" action="{{ route('reports.show', $type) }}" class="bg-white shadow-sm sm:rounded-lg p-6">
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
                    <a href="{{ route('reports.show', $type) }}" class="text-sm text-gray-600 underline">Reset</a>
                </div>
            </form>

            {{-- Summary + downloads --}}
            <section class="bg-white shadow-sm sm:rounded-lg p-6 space-y-4">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h3 class="font-semibold text-gray-800">{{ $report->title() }}</h3>
                        <p class="text-sm text-gray-500">{{ $report->describeFilters() }}</p>
                    </div>
                    <div class="flex gap-2">
                        <a href="{{ route('reports.csv', ['type' => $type] + $filters) }}"
                           class="inline-flex items-center px-4 py-2 bg-gray-800 rounded-md text-xs font-semibold text-white uppercase tracking-widest hover:bg-gray-700">Download CSV</a>
                        <a href="{{ route('reports.pdf', ['type' => $type] + $filters) }}"
                           class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md text-xs font-semibold text-gray-700 uppercase tracking-widest hover:bg-gray-50">Download PDF</a>
                    </div>
                </div>
                <dl class="grid grid-cols-2 gap-4 sm:grid-cols-4">
                    @foreach ($report->summary() as $label => $value)
                        <div class="rounded-md bg-gray-50 p-4">
                            <dt class="text-xs uppercase tracking-wide text-gray-500">{{ $label }}</dt>
                            <dd class="mt-1 text-2xl font-semibold text-gray-900">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
                @if ($total > \App\Http\Controllers\ReportController::PDF_ROW_LIMIT)
                    <p class="text-sm text-amber-800">The PDF shows the first {{ \App\Http\Controllers\ReportController::PDF_ROW_LIMIT }} rows; the CSV has all {{ $total }}.</p>
                @endif
            </section>

            {{-- Preview --}}
            <section class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <div class="px-4 py-3 text-sm text-gray-600 border-b border-gray-100">
                    Preview: {{ min($total, 15) }} of {{ $total }} {{ Str::plural('row', $total) }}
                </div>
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                        <tr>
                            @foreach ($report->headings() as $heading)
                                <th scope="col" class="px-3 py-2 whitespace-nowrap">{{ $heading }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($preview as $row)
                            <tr>
                                @foreach ($row as $cell)
                                    <td class="px-3 py-2 whitespace-nowrap max-w-xs truncate">{{ $cell ?? '—' }}</td>
                                @endforeach
                            </tr>
                        @empty
                            <tr><td colspan="{{ count($report->headings()) }}" class="px-4 py-10 text-center text-gray-500">No records match these filters.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </section>
        </div>
    </div>
</x-app-layout>
