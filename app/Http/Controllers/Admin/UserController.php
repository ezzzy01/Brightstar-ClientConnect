<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\AccountApproved;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Admin-only: approve new sign-ups, change roles, revoke access, delete accounts.
 * The whole controller is behind ->can('viewAny', User::class) in routes/web.php,
 * and each change also asks UserPolicy (so an admin can't lock themselves out).
 */
class UserController extends Controller
{
    /** GET /admin/users  Waiting-for-approval first, then everyone else. */
    public function index(): View
    {
        return view('admin.users.index', [
            'pending' => User::pending()->oldest()->get(),
            // assigned_tickets_count = open + in-progress tickets only
            'users' => User::approved()->orderBy('name')->withCount(['assignedTickets' => fn ($q) => $q->active()])->get(),
            'roles' => Role::cases(),
        ]);
    }

    /** PATCH /admin/users/{user}  Change the role, and approve or revoke access. */
    public function update(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('update', $user);

        $data = $request->validate([
            'role' => ['required', Rule::enum(Role::class)],
            'access' => ['required', Rule::in(['approve', 'keep', 'revoke'])],
        ]);

        $wasPending = ! $user->isApproved();

        if ($data['access'] === 'approve' && ! $user->hasVerifiedEmail()) {
            return back()->withErrors(['approve' => "{$user->name} hasn't verified their email yet, so it can't be approved."]);
        }

        // forceFill: role and approved_at are not fillable, so set them on purpose here,
        // in the one place that has already checked the user is an admin.
        $user->forceFill([
            'role' => $data['role'],
            'approved_at' => match ($data['access']) {
                'approve' => $user->approved_at ?? now(),
                'revoke' => null,
                'keep' => $user->approved_at,
            },
        ])->save();

        if ($wasPending && $user->isApproved()) {
            $user->notify(new AccountApproved);

            return back()->with('status', "{$user->name} approved as {$user->role->label()}. They've been emailed.");
        }

        return back()->with('status', "{$user->name} updated.");
    }

    /** DELETE /admin/users/{user}  Their customers/notes/tickets stay (FKs set to NULL). */
    public function destroy(User $user): RedirectResponse
    {
        Gate::authorize('delete', $user);

        $user->delete();

        return back()->with('status', "{$user->name}'s account deleted.");
    }
}
