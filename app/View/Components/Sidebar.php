<?php

namespace App\View\Components;

use App\Enums\Role;
use App\Models\Interaction;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\Component;

/**
 * The sidebar on every signed-in page: which links this person may see, and the counts next to them.
 * The decisions are made here in PHP, where they're easy to test (tests/Feature/LayoutTest.php);
 * resources/views/components/sidebar.blade.php only draws them.
 * It runs on every page, so each count is a single COUNT(*) on indexed columns.
 */
class Sidebar extends Component
{
    /**
     * Everyday work. Each link: label, route, active (a route pattern), icon,
     * and optionally count + hint (what the count means) + alert (red count).
     */
    public array $work = [];

    /** Reports and user management, only for the roles that have them. */
    public array $manage = [];

    public bool $approved;

    public function __construct()
    {
        $user = Auth::user();
        $this->approved = $user->isApproved();

        if (! $this->approved) {
            return; // Waiting for an admin: no CRM links yet, the sidebar shows a note instead.
        }

        $this->work = [
            ['label' => 'Dashboard', 'route' => 'dashboard', 'active' => 'dashboard', 'icon' => 'dashboard'],
            ['label' => 'Customers', 'route' => 'customers.index', 'active' => 'customers.*', 'icon' => 'customers'],
            [
                'label' => 'Interactions', 'route' => 'interactions.index', 'active' => 'interactions.*', 'icon' => 'interactions',
                // Same rule as the dashboard list: your own follow-ups; admins see everyone's.
                'count' => Interaction::followUpDue()->when(! $user->isAdmin(), fn ($q) => $q->where('user_id', $user->id))->count(),
                'hint' => $user->isAdmin() ? 'follow-ups due today or overdue' : 'of your follow-ups due today or overdue',
            ],
            [
                'label' => 'Tickets', 'route' => 'tickets.index', 'active' => 'tickets.*', 'icon' => 'tickets',
                // Only people who can be assigned tickets (admin, support) have a queue to count.
                'count' => $user->hasRole(Role::Admin, Role::Support) ? Ticket::active()->where('assigned_to', $user->id)->count() : 0,
                'hint' => 'active tickets assigned to you',
            ],
        ];

        if ($user->can('view-reports')) {
            $this->manage[] = ['label' => 'Reports', 'route' => 'reports.index', 'active' => 'reports.*', 'icon' => 'reports'];
        }

        if ($user->can('viewAny', User::class)) {
            $this->manage[] = [
                'label' => 'Users', 'route' => 'admin.users.index', 'active' => 'admin.users.*', 'icon' => 'users',
                'count' => User::pending()->count(), 'hint' => 'waiting for approval', 'alert' => true,
            ];
        }
    }

    public function render(): View
    {
        return view('components.sidebar');
    }
}
