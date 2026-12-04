<?php

namespace App\Http\Controllers;

use App\Http\Requests\CustomerRequest;
use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Resource controller: one method per CRUD action.
 * Routes come from Route::resource('customers', ...) in routes/web.php.
 */
class CustomerController extends Controller
{
    /** GET /customers  List with search, sort and 15 per page. */
    public function index(Request $request): View
    {
        $sort = $request->query('sort') === 'newest' ? 'newest' : 'name';

        // IC numbers are searchable only by users who may see them (see Customer::scopeSearch).
        $searchIdNumbers = $request->user()->can('view-sensitive-data');

        $customers = Customer::query()
            ->search($request->query('q'), $searchIdNumbers)
            // Adds interactions_max_occurred_at = the latest interaction date (a subquery, one SQL statement).
            ->withMax('interactions', 'occurred_at')
            ->when($sort === 'newest', fn ($q) => $q->latest(), fn ($q) => $q->orderBy('name'))
            ->paginate(15)
            ->withQueryString(); // keep ?q= and ?sort= on the page links

        return view('customers.index', [
            'customers' => $customers,
            'search' => $request->query('q', ''),
            'sort' => $sort,
            'searchIdNumbers' => $searchIdNumbers,
        ]);
    }

    /** GET /customers/create  Empty form. */
    public function create(): View
    {
        return view('customers.create', ['customer' => new Customer]);
    }

    /** POST /customers  Save a new customer. Validation already passed (CustomerRequest). */
    public function store(CustomerRequest $request): RedirectResponse
    {
        $customer = new Customer($request->validated());
        $customer->created_by = $request->user()->id;
        $customer->save();

        return redirect()->route('customers.show', $customer)
            ->with('status', "Customer {$customer->name} added.");
    }

    /** GET /customers/{customer}  Laravel finds the row by id (route model binding), or shows 404. */
    public function show(Customer $customer): View
    {
        // Load the creator and the timeline (with who logged each entry) up front.
        $customer->load(['creator', 'interactions.user', 'tickets']);

        return view('customers.show', ['customer' => $customer]);
    }

    /** GET /customers/{customer}/edit  Form filled with current values. */
    public function edit(Customer $customer): View
    {
        // The counts are for the delete warning at the bottom ("their 3 interactions will be deleted too").
        return view('customers.edit', ['customer' => $customer->loadCount(['interactions', 'tickets'])]);
    }

    /** PUT /customers/{customer}  Save changes. */
    public function update(CustomerRequest $request, Customer $customer): RedirectResponse
    {
        $customer->update($request->validated());

        return redirect()->route('customers.show', $customer)
            ->with('status', 'Customer updated.');
    }

    /** DELETE /customers/{customer} */
    public function destroy(Customer $customer): RedirectResponse
    {
        Gate::authorize('delete', $customer); // CustomerPolicy@delete, 403 if not allowed

        $name = $customer->name;
        $customer->delete();

        return redirect()->route('customers.index')
            ->with('status', "Customer {$name} deleted.");
    }
}
