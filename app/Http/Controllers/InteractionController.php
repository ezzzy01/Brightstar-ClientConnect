<?php

namespace App\Http\Controllers;

use App\Enums\InteractionType;
use App\Http\Requests\InteractionRequest;
use App\Models\Customer;
use App\Models\Interaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InteractionController extends Controller
{
    /**
     * GET /interactions  Every interaction, newest first, with filters:
     *   ?type=call   ?customer=tan   ?follow_up=due|pending
     */
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'type' => ['nullable', Rule::enum(InteractionType::class)],
            'customer' => ['nullable', 'string', 'max:100'],
            'follow_up' => ['nullable', Rule::in(['due', 'pending'])],
        ]);

        $interactions = Interaction::query()
            // An explicit JOIN, so we can filter on the customer's name in the same query:
            // SELECT interactions.* FROM interactions
            //   INNER JOIN customers ON customers.id = interactions.customer_id
            //   WHERE customers.name LIKE ?
            ->join('customers', 'customers.id', '=', 'interactions.customer_id')
            ->select('interactions.*')
            ->when($filters['type'] ?? null, fn ($q, $type) => $q->where('interactions.type', $type))
            ->when($filters['customer'] ?? null, fn ($q, $name) => $q->where('customers.name', 'like', "%{$name}%"))
            ->when(($filters['follow_up'] ?? null) === 'due', fn ($q) => $q->followUpDue()->reorder()->orderBy('follow_up_on'))
            ->when(($filters['follow_up'] ?? null) === 'pending', fn ($q) => $q->pendingFollowUp()->reorder()->orderBy('follow_up_on'))
            ->orderByDesc('interactions.occurred_at')
            // Eager loading: 2 extra queries in total instead of 2 per row (avoids the N+1 problem).
            ->with(['customer', 'user'])
            ->paginate(20)
            ->withQueryString();

        return view('interactions.index', [
            'interactions' => $interactions,
            'filters' => $filters,
            'types' => InteractionType::cases(),
            'dueCount' => Interaction::followUpDue()->count(),
        ]);
    }

    /** POST /customers/{customer}/interactions  Log a new interaction from the customer page. */
    public function store(InteractionRequest $request, Customer $customer): RedirectResponse
    {
        // make() through the relationship fills customer_id. user_id is not fillable,
        // so it is set directly (passing it inside create([...]) would be silently ignored).
        $interaction = $customer->interactions()->make($request->validated());
        $interaction->user_id = $request->user()->id;
        $interaction->save();

        return redirect()->route('customers.show', $customer)->with('status', 'Interaction logged.');
    }

    /** GET /interactions/{interaction}/edit */
    public function edit(Interaction $interaction): View
    {
        Gate::authorize('update', $interaction); // only the author (or an admin)

        return view('interactions.edit', ['interaction' => $interaction->load('customer')]);
    }

    /** PUT /interactions/{interaction} */
    public function update(InteractionRequest $request, Interaction $interaction): RedirectResponse
    {
        $interaction->fill($request->validated());

        // A new follow-up date reopens a follow-up that was marked done.
        if ($interaction->isDirty('follow_up_on')) {
            $interaction->follow_up_done_at = null;
        }

        $interaction->save();

        return redirect()->route('customers.show', $interaction->customer_id)->with('status', 'Interaction updated.');
    }

    /** DELETE /interactions/{interaction} */
    public function destroy(Interaction $interaction): RedirectResponse
    {
        Gate::authorize('delete', $interaction);

        $customerId = $interaction->customer_id;
        $interaction->delete();

        return redirect()->route('customers.show', $customerId)->with('status', 'Interaction deleted.');
    }

    /** PATCH /interactions/{interaction}/follow-up  Tick a follow-up as done. */
    public function completeFollowUp(Interaction $interaction): RedirectResponse
    {
        Gate::authorize('completeFollowUp', $interaction); // author or admin, like edit

        if ($interaction->hasPendingFollowUp()) {
            $interaction->forceFill(['follow_up_done_at' => now()])->save();
        }

        return back()->with('status', 'Follow-up marked as done.');
    }
}
