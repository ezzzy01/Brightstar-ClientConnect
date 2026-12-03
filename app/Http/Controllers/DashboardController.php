<?php

namespace App\Http\Controllers;

use App\Enums\InteractionType;
use App\Enums\Role;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Customer;
use App\Models\Interaction;
use App\Models\Ticket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * GET /dashboard  Numbers and lists are rendered on the server (fast first paint).
     * The charts load afterwards from /dashboard/charts with fetch() (see resources/js/dashboard.js).
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $isSupport = $user->hasRole(Role::Support);

        // One GROUP BY query for both active statuses, e.g. ['open' => 16, 'in_progress' => 14].
        $activeByStatus = Ticket::active()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $followUpsDue = Interaction::followUpDue()->count(); // due today or earlier
        $overdue = Interaction::overdue()->count();          // due yesterday or earlier
        $interactionsThisWeek = Interaction::where('occurred_at', '>=', now()->startOfWeek())->count();
        $interactionsLastWeek = Interaction::whereBetween('occurred_at', [now()->subWeek()->startOfWeek(), now()->subWeek()->endOfWeek()])->count();

        return view('dashboard', [
            'stats' => [
                'customers' => Customer::count(),
                'newCustomers' => Customer::where('created_at', '>=', now()->startOfMonth())->count(),
                'activeTickets' => (int) $activeByStatus->sum(),
                'openTickets' => (int) ($activeByStatus[TicketStatus::Open->value] ?? 0),
                'inProgressTickets' => (int) ($activeByStatus[TicketStatus::InProgress->value] ?? 0),
                'pendingFollowUps' => Interaction::pendingFollowUp()->count(),
                'overdue' => $overdue,
                'dueToday' => $followUpsDue - $overdue,
                'interactionsThisWeek' => $interactionsThisWeek,
                'interactionsLastWeek' => $interactionsLastWeek,
            ],

            // Each person sees their own follow-ups first; admins see everyone's.
            'followUps' => Interaction::followUpDue()
                ->when(! $user->isAdmin(), fn ($q) => $q->where('user_id', $user->id))
                ->with('customer')->orderBy('follow_up_on')->limit(6)->get(),
            'followUpsScope' => $user->isAdmin() ? 'everyone' : 'mine',

            // Support sees their own queue; everyone else sees the most urgent active tickets.
            'tickets' => Ticket::active()
                ->when($isSupport, fn ($q) => $q->where('assigned_to', $user->id))
                ->with(['customer', 'assignee'])
                ->orderByRaw(TicketPriority::orderBySql())->oldest()->limit(6)->get(),
            'ticketsScope' => $isSupport ? 'mine' : 'urgent',

            'recent' => Interaction::with(['customer', 'user'])->latest('occurred_at')->limit(6)->get(),
        ]);
    }

    /**
     * GET /dashboard/charts  JSON for the two charts.
     * Grouped by week in PHP (not with MySQL's YEARWEEK) so the same code runs on the
     * SQLite test database; 12 weeks of interactions is a small number of rows.
     */
    public function charts(): JsonResponse
    {
        $weeks = collect(range(11, 0))->map(fn ($i) => now()->startOfWeek()->subWeeks($i));

        $interactions = Interaction::where('occurred_at', '>=', $weeks->first())
            ->get(['type', 'occurred_at'])
            ->groupBy([
                fn ($i) => $i->type->value,
                fn ($i) => $i->occurred_at->copy()->startOfWeek()->toDateString(),
            ]);

        // Active tickets by status, split by priority, in one GROUP BY query:
        // ['open.high' => 5, 'open.medium' => 7, 'in_progress.low' => 2, ...]
        $active = Ticket::active()
            ->selectRaw('status, priority, count(*) as total')->groupBy('status', 'priority')
            ->toBase()->get()
            ->mapWithKeys(fn ($row) => ["{$row->status}.{$row->priority}" => (int) $row->total]);
        $statuses = TicketStatus::active();

        return response()->json([
            'interactionsPerWeek' => [
                'labels' => $weeks->map(fn (Carbon $w) => $w->format('j M'))->all(),
                'series' => collect(InteractionType::cases())->map(fn (InteractionType $type) => [
                    'key' => $type->value,
                    'label' => $type->label(),
                    'data' => $weeks->map(fn (Carbon $w) => isset($interactions[$type->value][$w->toDateString()])
                        ? $interactions[$type->value][$w->toDateString()]->count()
                        : 0)->all(),
                ])->all(),
            ],
            'activeTicketsByStatus' => [
                'labels' => array_map(fn (TicketStatus $status) => $status->label(), $statuses),
                // High first, so the urgent part of every bar starts at the baseline.
                'series' => collect(TicketPriority::cases())->reverse()->values()->map(fn (TicketPriority $priority) => [
                    'key' => $priority->value,
                    'label' => $priority->label(),
                    'data' => array_map(fn (TicketStatus $status) => $active["{$status->value}.{$priority->value}"] ?? 0, $statuses),
                ])->all(),
            ],
        ]);
    }
}
