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

        $activeTickets = Ticket::active();
        $interactionsThisWeek = Interaction::where('occurred_at', '>=', now()->startOfWeek())->count();
        $interactionsLastWeek = Interaction::whereBetween('occurred_at', [now()->subWeek()->startOfWeek(), now()->subWeek()->endOfWeek()])->count();

        return view('dashboard', [
            'stats' => [
                'customers' => Customer::count(),
                'newCustomers' => Customer::where('created_at', '>=', now()->startOfMonth())->count(),
                'activeTickets' => (clone $activeTickets)->count(),
                'highPriority' => (clone $activeTickets)->where('priority', TicketPriority::High)->count(),
                'followUpsDue' => Interaction::followUpDue()->count(),
                'overdue' => Interaction::pendingFollowUp()->whereDate('follow_up_on', '<', today())->count(),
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

        $activeByPriority = Ticket::active()
            ->selectRaw('priority, count(*) as total')->groupBy('priority')
            ->pluck('total', 'priority');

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
            'activeTicketsByPriority' => [
                'labels' => collect(TicketPriority::cases())->reverse()->map->label()->values()->all(),
                'data' => collect(TicketPriority::cases())->reverse()->map(fn ($p) => (int) ($activeByPriority[$p->value] ?? 0))->values()->all(),
            ],
        ]);
    }
}
