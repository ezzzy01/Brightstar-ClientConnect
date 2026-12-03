<?php

namespace App\Http\Requests;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        $ticket = $this->route('ticket');

        return $ticket
            ? $this->user()->can('update', $ticket)
            : $this->user()->can('create', Ticket::class);
    }

    public function rules(): array
    {
        return [
            'customer_id' => ['required', 'integer', 'exists:customers,id'], // must be a real customer
            'title' => ['required', 'string', 'max:200'],
            'description' => ['required', 'string', 'max:10000'],
            'status' => ['nullable', Rule::enum(TicketStatus::class)], // forced to open for Staff, see ticketData()
            'priority' => ['required', Rule::enum(TicketPriority::class)],
            // Only approved admins / support staff can be given a ticket.
            'assigned_to' => ['nullable', 'integer', Rule::in(User::assignable()->pluck('id'))],
        ];
    }

    /**
     * After validation: someone who may not manage tickets (Staff) can report one,
     * but it always starts Open and unassigned, whatever the request contained.
     */
    public function ticketData(): array
    {
        $data = $this->validated();

        if (! $this->user()->can('update', $this->route('ticket') ?? Ticket::class)) {
            $data['status'] = TicketStatus::Open->value;
            $data['assigned_to'] = null;
        }

        return $data;
    }

    public function attributes(): array
    {
        return ['customer_id' => 'customer', 'assigned_to' => 'assignee'];
    }
}
