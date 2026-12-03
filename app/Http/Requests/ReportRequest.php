<?php

namespace App\Http\Requests;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filters for /reports/{type}. Uses GET query parameters, so a filtered report
 * can be bookmarked or shared as a link.
 */
class ReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Gates defined in AppServiceProvider: export-customers / export-tickets
        return $this->user()->can('export-'.$this->route('type'));
    }

    public function rules(): array
    {
        return [
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'q' => ['nullable', 'string', 'max:100'],
            // customers
            'activity' => ['nullable', Rule::in(['active_tickets', 'never_contacted'])],
            // tickets
            'status' => ['nullable', Rule::in([...array_column(TicketStatus::cases(), 'value'), 'active', 'all'])],
            'priority' => ['nullable', Rule::enum(TicketPriority::class)],
            'assigned' => ['nullable', Rule::in(['unassigned', ...User::pluck('id')->map(fn ($id) => (string) $id)])],
        ];
    }

    public function attributes(): array
    {
        return ['from' => 'start date', 'to' => 'end date'];
    }
}
