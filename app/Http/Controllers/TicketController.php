<?php

namespace App\Http\Controllers;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Http\Requests\TicketRequest;
use App\Models\Customer;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TicketController extends Controller
{
    /** GET /tickets  Filterable list. Default view: active tickets, high priority first. */
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in([...array_column(TicketStatus::cases(), 'value'), 'active', 'all'])],
            'priority' => ['nullable', Rule::enum(TicketPriority::class)],
            'assigned' => ['nullable', Rule::in(['unassigned', ...User::pluck('id')->map(fn ($id) => (string) $id)])],
            'q' => ['nullable', 'string', 'max:100'],
            'sort' => ['nullable', Rule::in(['priority', 'newest', 'oldest'])],
        ]);
        $filters['status'] ??= 'active';
        $sort = $filters['sort'] ?? 'priority';

        $tickets = Ticket::query()
            ->filter($filters['status'] === 'all' ? array_diff_key($filters, ['status' => 1]) : $filters)
            ->with(['customer', 'assignee'])
            ->when($sort === 'priority', fn ($q) => $q->orderByRaw(TicketPriority::orderBySql())->oldest())
            ->when($sort === 'newest', fn ($q) => $q->latest())
            ->when($sort === 'oldest', fn ($q) => $q->oldest())
            ->paginate(20)
            ->withQueryString();

        return view('tickets.index', [
            'tickets' => $tickets,
            'filters' => $filters,
            'sort' => $sort,
            'staff' => User::assignable()->get(['id', 'name']),
            // One query for all four counts: SELECT status, COUNT(*) ... GROUP BY status
            'counts' => Ticket::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    /** GET /tickets/create  (?customer=5 pre-selects the customer, from the customer page) */
    public function create(Request $request): View
    {
        $ticket = new Ticket(['customer_id' => $request->integer('customer') ?: null]);

        return view('tickets.create', $this->formData($ticket));
    }

    /** POST /tickets */
    public function store(TicketRequest $request): RedirectResponse
    {
        $ticket = new Ticket($request->ticketData());
        $ticket->created_by = $request->user()->id;
        $ticket->save();

        return redirect()->route('tickets.show', $ticket)->with('status', "Ticket #{$ticket->id} created.");
    }

    /** GET /tickets/{ticket} */
    public function show(Ticket $ticket): View
    {
        $ticket->load(['customer', 'assignee', 'creator']);

        return view('tickets.show', [
            'ticket' => $ticket,
            'staff' => User::assignable()->get(['id', 'name']),
        ]);
    }

    /** GET /tickets/{ticket}/edit */
    public function edit(Ticket $ticket): View
    {
        Gate::authorize('update', $ticket);

        return view('tickets.edit', $this->formData($ticket));
    }

    /** PUT /tickets/{ticket} */
    public function update(TicketRequest $request, Ticket $ticket): RedirectResponse
    {
        $ticket->update($request->ticketData());

        return redirect()->route('tickets.show', $ticket)->with('status', 'Ticket updated.');
    }

    /**
     * PATCH /tickets/{ticket}/quick  Change only status and assignee from the ticket page,
     * without re-sending the whole form.
     */
    public function quickUpdate(Request $request, Ticket $ticket): RedirectResponse
    {
        Gate::authorize('update', $ticket);

        $data = $request->validate([
            'status' => ['required', Rule::enum(TicketStatus::class)],
            'assigned_to' => ['nullable', 'integer', Rule::in(User::assignable()->pluck('id'))],
        ]);

        $ticket->update($data);

        return back()->with('status', "Ticket #{$ticket->id} is now {$ticket->status->label()}"
            .($ticket->assignee ? ", assigned to {$ticket->assignee->name}." : ', unassigned.'));
    }

    /** DELETE /tickets/{ticket} */
    public function destroy(Ticket $ticket): RedirectResponse
    {
        Gate::authorize('delete', $ticket);

        $ticket->delete();

        return redirect()->route('tickets.index')->with('status', "Ticket #{$ticket->id} deleted.");
    }

    /** Lists needed by the create/edit form. */
    private function formData(Ticket $ticket): array
    {
        return [
            'ticket' => $ticket,
            'customers' => Customer::orderBy('name')->get(['id', 'name', 'phone']),
            'staff' => User::assignable()->get(['id', 'name', 'role']),
        ];
    }
}
